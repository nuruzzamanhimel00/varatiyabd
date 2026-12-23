<?php

namespace Database\Seeders;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Enums\ReviewReportReason;
use App\Enums\ReviewReportStatus;
use App\Enums\ReviewStatus;
use App\Models\CmsPage;
use App\Models\Inquiry;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Demo content that sits on top of {@see DemoSeeder}: profile pictures, information pages and seller
 * reviews (and switches the reviews module on so they are visible).
 *
 * Local/staging only: refuses to run in production. It only adds rows, skips anything already there,
 * and uses nothing copyrighted: avatars are generated silhouettes, the page text is original.
 */
class DemoContentSeeder extends Seeder
{
    /** @var array<string, mixed> */
    private array $content;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoContentSeeder creates fake content and must never run in production.');
        }

        mt_srand(20261224);
        $this->content = require __DIR__.'/demo/content.php';

        $admin = User::query()->where('email', 'admin@varatiyabd.test')->first();

        if ($admin === null) {
            $this->command?->warn('Demo accounts not found; run DemoSeeder first. Skipping demo content.');

            return;
        }

        $this->seedAvatars();
        $this->seedPages($admin);
        $this->seedReviews($admin);
    }

    /**
     * A generated, copyright-free silhouette for every demo account that has no picture yet.
     */
    private function seedAvatars(): void
    {
        $disk = Storage::disk((string) config('varatiya.uploads.disk'));
        $palette = [[198, 232, 214], [200, 220, 240], [250, 224, 190], [226, 210, 240], [240, 206, 206], [210, 236, 236], [236, 232, 190], [214, 222, 240]];

        $users = User::query()
            ->where('email', 'like', '%@varatiyabd.test')
            ->whereNull('avatar_path')
            ->orderBy('id')
            ->get();

        foreach ($users as $position => $user) {
            $binary = $this->silhouette($palette[$position % count($palette)], $position);

            if ($binary === null) {
                return;
            }

            $path = 'avatars/demo-'.Str::lower(Str::random(24)).'.jpg';
            $disk->put($path, $binary);
            $user->forceFill(['avatar_path' => $path])->save();
        }
    }

    /**
     * @param  array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}  $background
     */
    private function silhouette(array $background, int $variant): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $size = 640;
        $image = imagecreatetruecolor($size, $size);

        if ($image === false) {
            return null;
        }

        $bg = (int) imagecolorallocate($image, ...$background);
        $figure = (int) imagecolorallocate(
            $image,
            max(0, min(255, (int) ($background[0] * 0.55))),
            max(0, min(255, (int) ($background[1] * 0.6))),
            max(0, min(255, (int) ($background[2] * 0.62))),
        );
        imagefilledrectangle($image, 0, 0, $size, $size, $bg);

        $headWidth = 210 + ($variant % 3) * 14;
        imagefilledellipse($image, 320, 250, $headWidth, $headWidth + 26, $figure);
        imagefilledellipse($image, 320, 640, 460, 520, $figure);

        $small = imagecreatetruecolor(320, 320);

        if ($small === false) {
            return null;
        }

        imagecopyresampled($small, $image, 0, 0, 0, 0, 320, 320, $size, $size);

        ob_start();
        imagejpeg($small, null, 88);
        $binary = ob_get_clean();

        return $binary === false || $binary === '' ? null : $binary;
    }

    private function seedPages(User $admin): void
    {
        foreach ($this->content['pages'] as $row) {
            if (CmsPage::query()->where('slug', $row['slug'])->exists()) {
                continue;
            }

            $published = $row['status'] === 'published';

            (new CmsPage)->forceFill([
                'slug' => $row['slug'],
                'kind' => CmsPageKind::Custom,
                'status' => $published ? CmsPageStatus::Published : CmsPageStatus::Draft,
                'published_at' => $published ? now()->subDays(mt_rand(3, 20)) : null,
                'title_bn' => $row['title_bn'],
                'title_en' => $row['title_en'],
                'lead_bn' => $row['lead_bn'],
                'lead_en' => $row['lead_en'],
                'content_bn' => $row['content_bn'],
                'content_en' => $row['content_en'],
                'seo_title_bn' => $row['seo_title_bn'],
                'seo_title_en' => $row['seo_title_en'],
                'seo_description_bn' => $row['seo_description_bn'],
                'seo_description_en' => $row['seo_description_en'],
                'show_in_footer' => $row['show_in_footer'],
                'sort_order' => $row['sort_order'],
                'is_legal_draft' => false,
                'updated_by' => $admin->id,
            ])->save();
        }
    }

    private function seedReviews(User $admin): void
    {
        if (Review::query()->exists()) {
            return;
        }

        $inquiries = Inquiry::query()
            ->orderBy('id')
            ->get()
            ->unique(fn (Inquiry $inquiry): string => $inquiry->buyer_id.'-'.$inquiry->seller_id)
            ->values();

        $texts = $this->content['reviews'];
        $replies = $this->content['seller_replies'];
        $created = [];

        foreach ($inquiries->take(count($texts)) as $position => $inquiry) {
            $text = $texts[$position];
            $status = match (true) {
                $position === 3 || $position === 8 => ReviewStatus::Pending,
                $position === 10 => ReviewStatus::Hidden,
                default => ReviewStatus::Approved,
            };
            $when = now()->subDays(mt_rand(1, 40))->subMinutes(mt_rand(0, 900));
            $moderated = $status !== ReviewStatus::Pending;
            $replied = $status === ReviewStatus::Approved && in_array($position, [0, 4, 8], true);

            $review = (new Review)->forceFill([
                'reviewer_id' => $inquiry->buyer_id,
                'seller_id' => $inquiry->seller_id,
                'property_id' => $inquiry->property_id,
                'inquiry_id' => $inquiry->id,
                'rating' => $text['rating'],
                'title' => $text['title'],
                'body' => $text['body'],
                'locale' => 'bn',
                'status' => $status,
                'moderated_by' => $moderated ? $admin->id : null,
                'moderated_at' => $moderated ? $when->copy()->addHours(3) : null,
                'published_at' => $moderated ? $when->copy()->addHours(3) : null,
                'seller_reply' => $replied ? $replies[$position % count($replies)] : null,
                'seller_replied_at' => $replied ? $when->copy()->addDay() : null,
                'created_at' => $when,
                'updated_at' => $when,
            ]);
            $review->save();
            $created[] = $review;
        }

        $reportable = collect($created)->first(fn (Review $review): bool => $review->status === ReviewStatus::Approved && $review->rating >= 4);
        $reporter = $reportable === null ? null : User::query()->whereKeyNot($reportable->reviewer_id)->whereKeyNot($admin->id)->orderBy('id')->first();

        if ($reportable !== null && $reporter !== null) {
            (new ReviewReport)->forceFill([
                'review_id' => $reportable->id,
                'reporter_id' => $reporter->id,
                'reason' => ReviewReportReason::Offensive,
                'note' => $this->content['review_report_note'],
                'status' => ReviewReportStatus::Open,
            ])->save();
        }

        if ($created !== []) {
            app(Settings::class)->update('reviews', ['enabled' => true], $admin);
        }
    }
}
