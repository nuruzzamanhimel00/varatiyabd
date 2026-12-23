<?php

namespace App\Models;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Observers\CmsPageObserver;
use Carbon\CarbonImmutable;
use Database\Factories\CmsPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An admin-editable information page. `static` rows override the text of a
 * built-in page; `custom` rows are new pages served at /p/{slug}.
 *
 * Content is structured plain text, never HTML:
 * `{sections: [{heading, paragraphs[], items[], steps[]}], faqs: [{question, answer}]}`.
 *
 * @phpstan-type CmsContent array{sections: list<array{heading: string, paragraphs: list<string>, items: list<string>, steps: list<string>}>, faqs: list<array{question: string, answer: string}>}
 *
 * @property int $id
 * @property string $slug
 * @property CmsPageKind $kind
 * @property CmsPageStatus $status
 * @property CarbonImmutable|null $published_at
 * @property string|null $title_bn
 * @property string|null $title_en
 * @property string|null $lead_bn
 * @property string|null $lead_en
 * @property array<string, mixed>|null $content_bn
 * @property array<string, mixed>|null $content_en
 * @property string|null $seo_title_bn
 * @property string|null $seo_title_en
 * @property string|null $seo_description_bn
 * @property string|null $seo_description_en
 * @property string|null $og_image_path
 * @property bool $show_in_footer
 * @property int $sort_order
 * @property bool $is_legal_draft
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[ObservedBy([CmsPageObserver::class])]
#[Fillable([
    'slug',
    'kind',
    'status',
    'published_at',
    'title_bn',
    'title_en',
    'lead_bn',
    'lead_en',
    'content_bn',
    'content_en',
    'seo_title_bn',
    'seo_title_en',
    'seo_description_bn',
    'seo_description_en',
    'og_image_path',
    'show_in_footer',
    'sort_order',
    'is_legal_draft',
    'updated_by',
])]
class CmsPage extends Model
{
    /** @use HasFactory<CmsPageFactory> */
    use HasFactory;

    public const STATE_DRAFT = 'draft';

    public const STATE_SCHEDULED = 'scheduled';

    public const STATE_LIVE = 'live';

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kind' => 'custom',
        'status' => 'draft',
        'show_in_footer' => false,
        'sort_order' => 0,
        'is_legal_draft' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CmsPageKind::class,
            'status' => CmsPageStatus::class,
            'published_at' => 'datetime',
            'content_bn' => 'array',
            'content_en' => 'array',
            'show_in_footer' => 'boolean',
            'sort_order' => 'integer',
            'is_legal_draft' => 'boolean',
        ];
    }

    /**
     * Published and not scheduled for later: visible to the public.
     *
     * @param  Builder<CmsPage>  $query
     * @return Builder<CmsPage>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', CmsPageStatus::Published->value)
            ->where(fn (Builder $inner) => $inner->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * `draft`, `scheduled` (published with a future date) or `live`.
     */
    public function state(): string
    {
        if ($this->status !== CmsPageStatus::Published) {
            return self::STATE_DRAFT;
        }

        return $this->published_at !== null && $this->published_at->isFuture()
            ? self::STATE_SCHEDULED
            : self::STATE_LIVE;
    }

    public function isLive(): bool
    {
        return $this->state() === self::STATE_LIVE;
    }

    public function isCustom(): bool
    {
        return $this->kind === CmsPageKind::Custom;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
