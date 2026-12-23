<?php

namespace Database\Seeders;

use App\Enums\ContactMessageStatus;
use App\Enums\Furnishing;
use App\Enums\InquiryContactType;
use App\Enums\InquiryStatus;
use App\Enums\PropertyStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\TenantType;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VisitStatus;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\ContactMessage;
use App\Models\District;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use App\Models\PropertyReport;
use App\Models\PropertyStatusHistory;
use App\Models\PropertySubcategory;
use App\Models\PropertyView;
use App\Models\SavedSearch;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\Upazila;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\InquiryReceived;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\ReportResolved;
use App\Services\PropertyImageService;
use App\Services\SavedSearches\CriteriaNormalizer;
use App\Support\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Local/staging demo content: users in every moderation state, ~40 listings with photos, inquiries,
 * favourites, reports, views and an audit trail, so the public site and the admin panel look lived-in.
 *
 * Called by DatabaseSeeder outside production (`php artisan db:seed`), or alone with
 * `php artisan db:seed --class=DemoSeeder`. It only adds rows (never deletes), refuses to run in
 * production and skips anything it already created, so a second run changes nothing. Photos come
 * from database/seeders/demo/images (see CREDITS.json there). Every demo account gets the password
 * in demo/data.php (12345678).
 */
class DemoSeeder extends Seeder
{
    private const IMAGE_ROOT = __DIR__.'/demo/images';

    /** @var array<string, mixed> */
    private array $data;

    private string $passwordHash;

    private User $admin;

    /** @var list<User> */
    private array $sellers = [];

    /** @var list<User> */
    private array $buyers = [];

    /** @var array<string, int> next photo index per image group */
    private array $imageCursor = [];

    /** @var array<string, list<string>> */
    private array $imageFiles = [];

    public function run(PropertyImageService $images): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder creates fake accounts with a known password and must never run in production.');
        }

        mt_srand(20261223);
        $this->data = require __DIR__.'/demo/data.php';
        $this->passwordHash = Hash::make($this->data['password']);

        $this->call([LocationSeeder::class, CategorySeeder::class, AttributeSeeder::class]);

        $this->ensureStorageLink();
        $this->seedUsers();
        $created = $this->seedProperties($images);

        if ($created->isNotEmpty()) {
            $this->seedEngagement($created);
        }

        $this->seedCommunity();

        $this->report($created->count());
    }

    /**
     * Uploaded photos are served from public/storage; without the link every image would be blank.
     */
    private function ensureStorageLink(): void
    {
        if (config('varatiya.uploads.disk') !== 'public' || app()->runningUnitTests()) {
            return;
        }

        if (! file_exists(public_path('storage')) && ! is_link(public_path('storage'))) {
            $this->command?->call('storage:link');
        }
    }

    private function seedUsers(): void
    {
        $this->admin = $this->makeUser($this->data['admin'], UserRole::Admin, UserStatus::Approved, verified: true);

        foreach ($this->data['sellers'] as $row) {
            $this->sellers[] = $this->makeUser($row, UserRole::Seller, UserStatus::Approved, $row['verified'], $row['bio']);
        }

        foreach ($this->data['buyers'] as $row) {
            $this->buyers[] = $this->makeUser($row, UserRole::Buyer, UserStatus::Approved);
        }

        foreach ($this->data['queue_users'] as $row) {
            $this->makeUser(
                $row,
                UserRole::from($row['role']),
                UserStatus::from($row['status']),
                reason: $row['reason'] ?? null,
            );
        }
    }

    /**
     * @param  array{name: string, email: string, phone: string}  $row
     */
    private function makeUser(array $row, UserRole $role, UserStatus $status, bool $verified = false, ?string $bio = null, ?string $reason = null): User
    {
        $user = User::query()->where('email', $row['email'])->first();

        if ($user === null) {
            $joinedDaysAgo = $status === UserStatus::Approved ? mt_rand(20, 90) : mt_rand(0, 4);

            $user = (new User)->forceFill([
                'name' => $row['name'],
                'email' => $row['email'],
                'phone' => $row['phone'],
                'password' => $this->passwordHash,
                'locale' => 'bn',
                'bio' => $bio,
                'email_verified_at' => now(),
                'status' => $status,
                'status_reason' => $reason,
                'created_at' => now()->subDays($joinedDaysAgo + 1),
                'updated_at' => now()->subDays($joinedDaysAgo),
                'approved_at' => $status === UserStatus::Approved ? now()->subDays($joinedDaysAgo) : null,
                'approved_by' => $status === UserStatus::Approved && isset($this->admin) ? $this->admin->id : null,
                'admin_verified_at' => $verified && $role !== UserRole::Admin ? now()->subDays(mt_rand(5, 40)) : null,
            ]);
            $user->save();
        } elseif (! Hash::check($this->data['password'], $user->password)) {
            // Demo accounts always use the documented demo password, even on a database seeded earlier.
            $user->forceFill(['password' => $this->passwordHash])->save();
        }

        $user->assignRole($role);

        return $user;
    }

    /**
     * @return Collection<int, Property>
     */
    private function seedProperties(PropertyImageService $images): Collection
    {
        $categories = PropertyCategory::query()->get()->keyBy('slug');
        $subcategories = PropertySubcategory::query()->get()->keyBy('slug');
        $areaPools = $this->areaPools();
        $statusPlan = $this->statusPlan();
        $created = collect();

        if (Property::withTrashed()->whereIn('user_id', collect($this->sellers)->pluck('id'))->exists()) {
            $this->command?->warn('Demo listings already exist; skipping listings, photos and engagement.');

            return $created;
        }
        $index = 0;

        foreach ($this->data['kinds'] as $kind) {
            for ($n = 0; $n < $kind['count']; $n++, $index++) {
                $districtSlug = $this->data['district_plan'][$index % count($this->data['district_plan'])];
                $area = $this->pick($areaPools[$districtSlug]);
                $status = $n === 0 ? PropertyStatus::Approved : ($statusPlan[$index] ?? PropertyStatus::Approved);
                $seller = $this->sellers[$index % count($this->sellers)];

                $property = $this->makeProperty(
                    $kind,
                    $n,
                    $index,
                    $categories[$kind['category']],
                    $subcategories[$kind['subcategory']],
                    $area,
                    $districtSlug,
                    $status,
                    $seller,
                );

                if ($property === null) {
                    continue;
                }

                $this->attachImages($images, $property, $kind);
                $this->attachAttributes($property, $kind);
                $created->push($property);
            }
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $kind
     */
    private function makeProperty(array $kind, int $n, int $index, PropertyCategory $category, PropertySubcategory $subcategory, Area $area, string $districtSlug, PropertyStatus $status, User $seller): ?Property
    {
        $areaName = $area->name_bn;
        $beds = $kind['beds'] === null ? null : mt_rand($kind['beds'][0], $kind['beds'][1]);
        $title = strtr($this->pick($kind['title_bn']), ['{area}' => $areaName, '{beds}' => $this->bn($beds ?? 1)]);

        if (Property::withTrashed()->where('title', $title)->where('user_id', $seller->id)->exists()) {
            return null;
        }

        $upazila = $area->upazila;
        $district = $upazila->district;
        $factor = $this->data['district_factor'][$districtSlug] ?? 0.7;
        $rent = (int) (round(mt_rand($kind['rent'][0], $kind['rent'][1]) * $factor / 500) * 500);
        $size = (int) (round(mt_rand($kind['size'][0], $kind['size'][1]) / 10) * 10);
        $residential = $kind['category'] === 'residential';
        $createdAt = now()->subDays(mt_rand(3, 45))->subMinutes(mt_rand(0, 1000));
        $publishedAt = $createdAt->copy()->addDay();
        $slug = $this->uniqueSlug(Str::slug(strtr($kind['title_en'], ['{beds}' => $beds ?? 1, '{area_en}' => $area->name_en])) ?: 'listing');
        $floors = mt_rand($kind['floors'][0], $kind['floors'][1]);

        $property = (new Property)->forceFill([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'title' => $title,
            'slug' => $slug,
            'description' => $this->pick($kind['desc_bn']),
            'size_sqft' => $size,
            'monthly_rent' => $rent,
            'advance_rent' => $rent * ($residential ? 2 : 3),
            'security_deposit' => $residential ? null : $rent * 2,
            'service_charge' => $residential && $kind['key'] === 'flat' ? mt_rand(5, 20) * 100 : null,
            'rent_type' => 'monthly',
            'available_from' => now()->addDays(mt_rand(1, 40))->toDateString(),
            'status' => $status,
            'division_id' => $district->division_id,
            'district_id' => $district->id,
            'city_id' => $area->city_id ?? $upazila->city_id,
            'upazila_id' => $upazila->id,
            'area_id' => $area->id,
            'road_address' => 'রোড '.$this->bn(mt_rand(1, 28)).', বাড়ি '.$this->bn(mt_rand(1, 90)),
            'full_address' => 'বাড়ি '.$this->bn(mt_rand(1, 90)).', রোড '.$this->bn(mt_rand(1, 28)).', '.$area->name_bn.', '.$upazila->name_bn.', '.$district->name_bn,
            'latitude' => round((float) $area->latitude + mt_rand(-40, 40) / 10000, 7),
            'longitude' => round((float) $area->longitude + mt_rand(-40, 40) / 10000, 7),
            'contact_phone' => $seller->phone,
            'whatsapp_number' => $index % 2 === 0 ? $seller->phone : null,
            'show_phone' => true,
            'bedrooms' => $beds,
            'bathrooms' => $kind['baths'] === null ? null : mt_rand($kind['baths'][0], $kind['baths'][1]),
            'balcony' => $kind['key'] === 'flat' ? mt_rand(1, 3) : null,
            'floor_number' => $floors,
            'total_floors' => $floors + mt_rand(0, 4),
            'furnishing' => $residential ? $this->pick([Furnishing::Furnished, Furnishing::SemiFurnished, Furnishing::Unfurnished, Furnishing::Unfurnished]) : null,
            'tenant_type' => $this->tenantFor($kind),
            'has_parking' => $kind['key'] === 'flat' ? mt_rand(0, 1) === 1 : in_array($kind['key'], ['house', 'showroom', 'office', 'storage'], true),
            'has_lift' => in_array($kind['key'], ['flat', 'office', 'coworking'], true) && $floors >= 4,
            'views_count' => 0,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->applyStatus($property, $status, $publishedAt);
        $property->save();
        $this->recordHistory($property, $status, $seller, $createdAt);

        return $property;
    }

    private function applyStatus(Property $property, PropertyStatus $status, CarbonInterface $publishedAt): void
    {
        $live = [PropertyStatus::Approved, PropertyStatus::Rented, PropertyStatus::Expired];

        if (in_array($status, $live, true)) {
            // A few approved listings are close to their expiry date so the dashboards show the warning.
            $expiringSoon = $status === PropertyStatus::Approved && mt_rand(1, 10) === 1;
            $published = $expiringSoon ? now()->subDays(mt_rand(53, 58)) : ($status === PropertyStatus::Expired ? now()->subDays(75) : $publishedAt);

            $property->forceFill([
                'published_at' => $published,
                'approved_at' => $published,
                'approved_by' => $this->admin->id,
                'expires_at' => $published->copy()->addDays(60),
                'rented_at' => $status === PropertyStatus::Rented ? now()->subDays(mt_rand(1, 8)) : null,
            ]);
        }

        if ($status === PropertyStatus::Rejected) {
            $property->rejection_reason = $this->pick($this->data['rejection_reasons']);
        }

        if ($status === PropertyStatus::ChangesRequested) {
            $property->rejection_reason = $this->pick($this->data['changes_notes']);
        }
    }

    private function recordHistory(Property $property, PropertyStatus $status, User $seller, CarbonInterface $createdAt): void
    {
        $steps = match ($status) {
            PropertyStatus::Draft => [],
            PropertyStatus::Pending => [[PropertyStatus::Draft, PropertyStatus::Pending, $seller, null]],
            PropertyStatus::Rejected, PropertyStatus::ChangesRequested => [
                [PropertyStatus::Draft, PropertyStatus::Pending, $seller, null],
                [PropertyStatus::Pending, $status, $this->admin, $property->rejection_reason],
            ],
            PropertyStatus::Rented => [
                [PropertyStatus::Draft, PropertyStatus::Pending, $seller, null],
                [PropertyStatus::Pending, PropertyStatus::Approved, $this->admin, null],
                [PropertyStatus::Approved, PropertyStatus::Rented, $seller, null],
            ],
            PropertyStatus::Expired => [
                [PropertyStatus::Draft, PropertyStatus::Pending, $seller, null],
                [PropertyStatus::Pending, PropertyStatus::Approved, $this->admin, null],
                [PropertyStatus::Approved, PropertyStatus::Expired, $this->admin, 'মেয়াদ শেষ'],
            ],
            default => [
                [PropertyStatus::Draft, PropertyStatus::Pending, $seller, null],
                [PropertyStatus::Pending, PropertyStatus::Approved, $this->admin, null],
            ],
        };

        foreach ($steps as $offset => [$from, $to, $by, $note]) {
            (new PropertyStatusHistory)->forceFill([
                'property_id' => $property->id,
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $by->id,
                'note' => $note,
                'is_internal' => false,
                'created_at' => $createdAt->copy()->addHours(($offset + 1) * 6),
            ])->save();
        }

        $this->recordAudit($property, $status, $seller, $createdAt);
        $this->notifySeller($property, $status, $seller);
    }

    private function recordAudit(Property $property, PropertyStatus $status, User $seller, CarbonInterface $createdAt): void
    {
        $action = $this->auditAction($status);

        if ($action === null) {
            return;
        }

        $actor = $status === PropertyStatus::Pending ? $seller : $this->admin;
        $log = ActivityLogger::log($actor, $action, $property, ['title' => $property->title]);
        $log->forceFill(['created_at' => $createdAt->copy()->addHours(12)])->save();
    }

    private function auditAction(PropertyStatus $status): ?string
    {
        return match ($status) {
            PropertyStatus::Approved, PropertyStatus::Rented => 'property.approved',
            PropertyStatus::Rejected => 'property.rejected',
            PropertyStatus::ChangesRequested => 'property.changes_requested',
            PropertyStatus::Pending => 'property.submitted',
            default => null,
        };
    }

    private function notifySeller(Property $property, PropertyStatus $status, User $seller): void
    {
        if (in_array($status, [PropertyStatus::Approved, PropertyStatus::Rented], true)) {
            $seller->notifyNow(new PropertyApprovedNotification($property->id, $property->title), ['database']);
        }

        if ($status === PropertyStatus::Rejected) {
            $seller->notifyNow(new PropertyRejectedNotification($property->id, $property->title, $property->rejection_reason), ['database']);
        }
    }

    /**
     * @param  array<string, mixed>  $kind
     */
    private function attachImages(PropertyImageService $images, Property $property, array $kind): void
    {
        $groups = $kind['groups'];
        $wanted = min((int) $kind['images'], (int) config('varatiya.demo.max_images_per_listing', 99));

        for ($i = 0; $i < $wanted; $i++) {
            $group = $groups[$i % count($groups)];
            $file = $this->nextImage($group);

            if ($file === null) {
                continue;
            }

            $images->store($property, new UploadedFile($file, basename($file), 'image/jpeg', null, true));
        }
    }

    private function nextImage(string $group): ?string
    {
        if (! isset($this->imageFiles[$group])) {
            $files = glob(self::IMAGE_ROOT."/{$group}/*.jpg") ?: [];
            sort($files);
            $this->imageFiles[$group] = $files;
        }

        if ($this->imageFiles[$group] === []) {
            return null;
        }

        $cursor = $this->imageCursor[$group] ?? 0;
        $this->imageCursor[$group] = $cursor + 1;

        return $this->imageFiles[$group][$cursor % count($this->imageFiles[$group])];
    }

    /**
     * @param  array<string, mixed>  $kind
     */
    private function attachAttributes(Property $property, array $kind): void
    {
        $definitions = PropertyAttributeDefinition::query()
            ->where('category_id', $property->category_id)
            ->where('is_active', true)
            ->with('subcategories')
            ->get()
            ->filter(fn (PropertyAttributeDefinition $definition): bool => $definition->subcategories->isEmpty()
                || $definition->subcategories->contains('id', $property->subcategory_id));

        foreach ($definitions as $definition) {
            $fixed = $kind['attributes'][$definition->key] ?? null;

            $value = match (true) {
                $fixed !== null => is_bool($fixed) ? ($fixed ? '1' : '0') : (string) $fixed,
                $definition->type === 'boolean' => mt_rand(0, 1) === 1 ? '1' : '0',
                $definition->type === 'select' => (string) ($this->pick((array) $definition->options)['value'] ?? ''),
                $definition->type === 'number' => (string) mt_rand(1, 6),
                $definition->is_required => 'প্রযোজ্য',
                default => null,
            };

            if ($value === null || $value === '') {
                continue;
            }

            PropertyAttribute::query()->updateOrCreate(
                ['property_id' => $property->id, 'definition_id' => $definition->id],
                ['value' => $value],
            );
        }
    }

    /**
     * @param  Collection<int, Property>  $created
     */
    private function seedEngagement(Collection $created): void
    {
        $live = $created->filter(fn (Property $p): bool => in_array($p->status, [PropertyStatus::Approved, PropertyStatus::Rented], true))->values();
        $approved = $live->filter(fn (Property $p): bool => $p->status === PropertyStatus::Approved)->values();

        $this->seedViews($live);
        $this->seedFavourites($approved);
        $this->seedInquiries($approved);
        $this->seedReports($approved);
        $this->seedAccountLogs();
    }

    /**
     * Visit requests, saved searches, support tickets and contact messages.
     * Independent of the listing seed so it can top up an older demo database;
     * skipped when demo visit requests already exist.
     */
    private function seedCommunity(): void
    {
        $buyerIds = collect($this->buyers)->pluck('id');

        if (VisitRequest::query()->whereIn('buyer_id', $buyerIds)->exists()) {
            $this->command?->warn('Demo visit requests, saved searches and tickets already exist; skipping.');

            return;
        }

        $approved = Property::query()
            ->whereIn('user_id', collect($this->sellers)->pluck('id'))
            ->where('status', PropertyStatus::Approved->value)
            ->orderBy('id')
            ->get();

        $this->seedVisits($approved);
        $this->seedSavedSearches();
        $this->seedSupport();
    }

    /**
     * @param  Collection<int, Property>  $approved
     */
    private function seedVisits(Collection $approved): void
    {
        $plan = [
            VisitStatus::Pending, VisitStatus::Pending, VisitStatus::Pending, VisitStatus::Pending,
            VisitStatus::Accepted, VisitStatus::Accepted, VisitStatus::Accepted,
            VisitStatus::Rescheduled, VisitStatus::Completed, VisitStatus::Completed,
            VisitStatus::Rejected, VisitStatus::Cancelled,
        ];
        $times = ['10:00', '11:30', '15:00', '17:30', '18:00'];

        foreach ($plan as $position => $status) {
            $property = $approved->get($position * 2);
            $buyer = $this->buyers[$position % count($this->buyers)] ?? null;

            if ($property === null || $buyer === null) {
                continue;
            }

            $past = $status === VisitStatus::Completed;
            $when = now()->subDays(mt_rand(0, 6))->subMinutes(mt_rand(0, 600));
            $date = $past ? now('Asia/Dhaka')->subDays(mt_rand(1, 5)) : now('Asia/Dhaka')->addDays(mt_rand(1, 9));

            $factory = VisitRequest::factory();
            $factory = match ($status) {
                VisitStatus::Accepted => $factory->accepted(),
                VisitStatus::Rescheduled => $factory->rescheduled(),
                VisitStatus::Completed => $factory->completed(),
                VisitStatus::Rejected => $factory->rejected((string) $this->pick($this->data['visit_notes'])),
                VisitStatus::Cancelled => $factory->cancelled(),
                default => $factory,
            };

            $visit = $factory->create([
                'property_id' => $property->id,
                'seller_id' => $property->user_id,
                'buyer_id' => $buyer->id,
                'preferred_date' => $date->toDateString(),
                'preferred_time' => $times[$position % count($times)],
                'message' => $this->pick($this->data['visit_messages']),
                'buyer_phone' => $status === VisitStatus::Accepted ? $buyer->phone : null,
            ]);

            $visit->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
        }
    }

    private function seedSavedSearches(): void
    {
        foreach (array_slice($this->buyers, 0, 3) as $offset => $buyer) {
            foreach ($this->data['saved_searches'] as $position => $row) {
                if (($position + $offset) % 2 === 1) {
                    continue;
                }

                SavedSearch::query()->firstOrCreate(
                    ['user_id' => $buyer->id, 'criteria_hash' => CriteriaNormalizer::hash($row['criteria'])],
                    [
                        'name' => $row['name'],
                        'source' => SavedSearch::SOURCE_LIST,
                        'criteria' => $row['criteria'],
                        'notify' => $position !== 1,
                        'last_checked_at' => now()->subHours(mt_rand(1, 20)),
                    ],
                );
            }
        }
    }

    private function seedSupport(): void
    {
        $statuses = [TicketStatus::Open, TicketStatus::InProgress, TicketStatus::WaitingForUser, TicketStatus::Resolved, TicketStatus::Closed];
        $priorities = [TicketPriority::Normal, TicketPriority::High, TicketPriority::Normal, TicketPriority::Low, TicketPriority::Urgent];
        $users = array_merge($this->buyers, $this->sellers);

        foreach ($this->data['tickets'] as $position => $row) {
            $owner = $users[$position % count($users)];
            $status = $statuses[$position % count($statuses)];
            $created = now()->subDays(mt_rand(1, 9))->subMinutes(mt_rand(0, 600));
            $replied = $status !== TicketStatus::Open;

            $ticket = SupportTicket::factory()->status($status)->create([
                'user_id' => $owner->id,
                'category' => TicketCategory::from($row['category']),
                'subject' => $row['subject'],
                'description' => $row['description'],
                'priority' => $priorities[$position % count($priorities)],
                'assigned_admin_id' => $replied ? $this->admin->id : null,
                'last_reply_at' => $created,
            ]);

            $first = SupportTicketMessage::factory()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $owner->id,
                'body' => $row['description'],
            ]);
            $first->forceFill(['created_at' => $created, 'updated_at' => $created])->save();

            if ($replied) {
                $answerAt = $created->copy()->addHours(3);
                $answer = SupportTicketMessage::factory()->create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $this->admin->id,
                    'body' => $row['reply'],
                ]);
                $note = SupportTicketMessage::factory()->internal()->create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $this->admin->id,
                    'body' => 'যাচাই করে দেখা হয়েছে, ব্যবহারকারীকে উত্তর দেওয়া হয়েছে।',
                ]);
                $answer->forceFill(['created_at' => $answerAt, 'updated_at' => $answerAt])->save();
                $note->forceFill(['created_at' => $answerAt, 'updated_at' => $answerAt])->save();
                $ticket->forceFill(['last_reply_at' => $answerAt])->save();
            }

            $ticket->forceFill(['created_at' => $created, 'updated_at' => $created])->save();
        }

        $messageStatuses = [ContactMessageStatus::New, ContactMessageStatus::New, ContactMessageStatus::Read, ContactMessageStatus::Replied];

        foreach ($this->data['contact_messages'] as $position => $row) {
            $message = ContactMessage::factory()->create([
                'name' => $row['name'],
                'email' => $row['email'],
                'subject' => $row['subject'],
                'message' => $row['message'],
                'status' => $messageStatuses[$position % count($messageStatuses)],
            ]);
            $at = now()->subDays(mt_rand(0, 8))->subMinutes(mt_rand(0, 600));
            $message->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        }
    }

    /**
     * @param  Collection<int, Property>  $live
     */
    private function seedViews(Collection $live): void
    {
        $now = now();

        foreach ($live as $property) {
            $count = mt_rand(8, 90);
            $rows = [];

            for ($i = 0; $i < $count; $i++) {
                $rows[] = [
                    'property_id' => $property->id,
                    'user_id' => null,
                    'visitor_hash' => hash('sha256', "demo-{$property->id}-{$i}"),
                    'viewed_at' => $now->copy()->subDays(mt_rand(0, 29))->subMinutes(mt_rand(0, 1400)),
                ];
            }

            PropertyView::query()->insert($rows);
            Property::query()->whereKey($property->id)->update(['views_count' => $count]);
        }
    }

    /**
     * @param  Collection<int, Property>  $approved
     */
    private function seedFavourites(Collection $approved): void
    {
        foreach ($this->buyers as $buyer) {
            foreach ($this->sample($approved, mt_rand(3, 6)) as $property) {
                Favourite::query()->firstOrCreate(['user_id' => $buyer->id, 'property_id' => $property->id]);
            }
        }
    }

    /**
     * @param  Collection<int, Property>  $approved
     */
    private function seedInquiries(Collection $approved): void
    {
        $statuses = [InquiryStatus::New, InquiryStatus::New, InquiryStatus::Viewed, InquiryStatus::Contacted, InquiryStatus::Interested, InquiryStatus::NotInterested, InquiryStatus::Completed, InquiryStatus::Closed];
        $types = [InquiryContactType::Form, InquiryContactType::Form, InquiryContactType::Call, InquiryContactType::Whatsapp];

        foreach ($approved->take(16) as $position => $property) {
            $buyers = $this->sample(collect($this->buyers), mt_rand(1, 2));

            foreach ($buyers as $buyer) {
                $status = $statuses[($position + $buyer->id) % count($statuses)];
                $type = $types[($position + $buyer->id) % count($types)];
                $when = now()->subDays(mt_rand(0, 14))->subMinutes(mt_rand(0, 900));

                $inquiry = Inquiry::query()->firstOrCreate(
                    ['property_id' => $property->id, 'buyer_id' => $buyer->id],
                    [
                        'seller_id' => $property->user_id,
                        'contact_type' => $type,
                        'message' => $type === InquiryContactType::Form ? $this->pick($this->data['inquiry_messages']) : null,
                        'status' => $status,
                        'contacted_at' => in_array($status, [InquiryStatus::New, InquiryStatus::Viewed], true) ? null : $when->copy()->addHours(2),
                        'viewed_at' => $status === InquiryStatus::New ? null : $when->copy()->addHour(),
                    ],
                );

                if ($inquiry->wasRecentlyCreated) {
                    $inquiry->forceFill(['created_at' => $when, 'updated_at' => $when])->save();
                    $property->owner->notifyNow(new InquiryReceived(Str::before($buyer->name, ' '), $property->title), ['database']);
                }
            }
        }
    }

    /**
     * @param  Collection<int, Property>  $approved
     */
    private function seedReports(Collection $approved): void
    {
        $plan = [
            [ReportReason::IncorrectInformation, ReportStatus::Open],
            [ReportReason::FakeProperty, ReportStatus::Open],
            [ReportReason::AlreadyRented, ReportStatus::Reviewing],
            [ReportReason::WrongLocation, ReportStatus::Resolved],
            [ReportReason::DuplicateListing, ReportStatus::Dismissed],
        ];

        foreach ($plan as $i => [$reason, $status]) {
            $property = $approved[($i * 3 + 2) % max(1, $approved->count())] ?? null;

            if ($property === null) {
                continue;
            }

            $reporter = $this->buyers[$i % count($this->buyers)];
            $handled = in_array($status, [ReportStatus::Resolved, ReportStatus::Dismissed, ReportStatus::Reviewing], true);

            $report = PropertyReport::query()->firstOrCreate(
                ['property_id' => $property->id, 'reporter_id' => $reporter->id],
                [
                    'reason' => $reason,
                    'details' => $this->data['report_details'][$i % count($this->data['report_details'])],
                    'status' => $status,
                    'handled_by' => $handled ? $this->admin->id : null,
                ],
            );

            if ($report->wasRecentlyCreated && $status === ReportStatus::Resolved) {
                $reporter->notifyNow(new ReportResolved($property->title), ['database']);
            }
        }
    }

    /**
     * Account moderation entries for the admin activity feed.
     */
    private function seedAccountLogs(): void
    {
        foreach (array_merge($this->sellers, $this->buyers) as $user) {
            $exists = ActivityLog::query()->where('action', 'user.approved')->where('subject_type', 'user')->where('subject_id', $user->id)->exists();

            if (! $exists) {
                $log = ActivityLogger::log($this->admin, 'user.approved', $user, ['name' => $user->name]);
                $log->forceFill(['created_at' => now()->subDays(mt_rand(15, 60))])->save();
            }
        }
    }

    /**
     * Areas with coordinates per district slug (listings need a map position).
     *
     * @return array<int|string, list<Area>>
     */
    private function areaPools(): array
    {
        $pools = [];

        foreach (array_keys($this->data['district_factor']) as $slug) {
            $district = District::query()->where('slug', $slug)->firstOrFail();
            $upazilaIds = Upazila::query()->where('district_id', $district->id)->pluck('id');

            $pools[$slug] = array_values(Area::query()
                ->whereIn('upazila_id', $upazilaIds)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('id')
                ->with('upazila.district')
                ->get()
                ->all());

            if ($pools[$slug] === []) {
                throw new RuntimeException("No areas with coordinates found for district [{$slug}]; seed locations first.");
            }
        }

        return $pools;
    }

    /**
     * Non-approved statuses spread over listing positions.
     *
     * @return array<int, PropertyStatus>
     */
    private function statusPlan(): array
    {
        $total = array_sum(array_column($this->data['kinds'], 'count'));
        $firstOfKind = [];
        $cursor = 0;

        foreach ($this->data['kinds'] as $kind) {
            $firstOfKind[$cursor] = true;
            $cursor += $kind['count'];
        }

        $candidates = [];

        for ($i = 0; $i < $total; $i++) {
            if (! isset($firstOfKind[$i])) {
                $candidates[] = $i;
            }
        }

        $slots = [];

        foreach ($this->data['status_mix'] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $slots[] = PropertyStatus::from($status);
            }
        }

        $plan = [];

        foreach ($slots as $status) {
            $pickIndex = mt_rand(0, count($candidates) - 1);
            $plan[$candidates[$pickIndex]] = $status;
            array_splice($candidates, $pickIndex, 1);
        }

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $kind
     */
    private function tenantFor(array $kind): TenantType
    {
        if ($kind['category'] !== 'residential') {
            return TenantType::Any;
        }

        return TenantType::from($this->pick($kind['tenant']));
    }

    private function report(int $created): void
    {
        $this->command?->info("DemoSeeder: {$created} new listings.");
        $this->command?->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin (use /admin/login)', $this->data['admin']['email'], $this->data['password']],
                ['Seller', $this->data['sellers'][0]['email'], $this->data['password']],
                ['Buyer', $this->data['buyers'][0]['email'], $this->data['password']],
            ],
        );
    }

    /**
     * Deterministic random pick (seeded by mt_srand in run()).
     *
     * @param  array<mixed>  $items
     */
    private function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }

    /**
     * Deterministic random sample (Collection::shuffle() takes no seed in this Laravel version).
     *
     * @template TValue
     *
     * @param  Collection<int, TValue>  $items
     * @return Collection<int, TValue>
     */
    private function sample(Collection $items, int $count): Collection
    {
        return $items->sortBy(fn (): int => mt_rand())->values()->take($count)->values();
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base;

        for ($suffix = 2; Property::withTrashed()->where('slug', $slug)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    private function bn(int $number): string
    {
        return strtr((string) $number, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}
