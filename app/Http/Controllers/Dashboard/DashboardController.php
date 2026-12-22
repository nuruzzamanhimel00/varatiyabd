<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\InquiryStatus;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Engagement\Concerns\PresentsProperties;
use App\Models\Area;
use App\Models\District;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\Upazila;
use App\Models\User;
use App\Services\SellerStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Role-aware home. Sellers see their listings and inbox, buyers their saved
 * listings and sent inquiries; a user with both roles gets both sections and
 * an admin-only account falls back to the buyer view plus a link to the
 * admin overview. Every query is scoped to the signed-in user.
 */
class DashboardController extends Controller
{
    use PresentsProperties;

    public const RECENT_INQUIRIES = 5;

    public const ATTENTION_LIMIT = 10;

    public const EXPIRING_WITHIN_DAYS = 7;

    public const SAVED_PREVIEW = 4;

    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('roles');

        $isSeller = $user->isSeller();
        $showBuyer = $user->isBuyer() || ! $isSeller;

        return Inertia::render('dashboard/index', [
            'sections' => [
                'seller' => $isSeller,
                'buyer' => $showBuyer,
                'admin' => $user->isAdmin(),
            ],
            'seller' => fn (): ?array => $isSeller ? $this->seller($user) : null,
            'buyer' => fn (): ?array => $showBuyer ? $this->buyer($user) : null,
            ...($isSeller ? ['seller_stats' => Inertia::defer(fn (): array => SellerStats::for($user))] : []),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seller(User $user): array
    {
        $counts = $user->properties()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (PropertyStatus::cases() as $status) {
            if ($status !== PropertyStatus::Archived) {
                $statusCounts[$status->value] = (int) ($counts[$status->value] ?? 0);
            }
        }

        $received = $user->receivedInquiries()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $attention = $this->attentionQuery($user);

        return [
            'status_counts' => $statusCounts,
            'total_listings' => array_sum($statusCounts),
            'attention' => [
                'total' => (clone $attention)->count(),
                'items' => $attention
                    ->orderBy('updated_at')
                    ->orderBy('id')
                    ->limit(self::ATTENTION_LIMIT)
                    ->get()
                    ->map(fn (Property $property): array => $this->attentionRow($property))
                    ->all(),
            ],
            'inquiries' => [
                'total' => (int) $received->sum(),
                'new' => (int) ($received[InquiryStatus::New->value] ?? 0),
                'recent' => $user->receivedInquiries()
                    ->with(['property' => fn ($query) => $query->withTrashed()->select('id', 'title'), 'buyer:id,name'])
                    ->latest()
                    ->latest('id')
                    ->limit(self::RECENT_INQUIRIES)
                    ->get()
                    ->map(fn (Inquiry $inquiry): array => $this->inquiryRow($inquiry, $inquiry->buyer->name))
                    ->all(),
            ],
        ];
    }

    /**
     * Rejected, changes requested, expired, or approved with the expiry date
     * inside the next week (or already behind us but not yet swept).
     *
     * @return Builder<Property>
     */
    private function attentionQuery(User $user): Builder
    {
        $soon = now()->addDays(self::EXPIRING_WITHIN_DAYS);

        return Property::query()
            ->where('user_id', $user->getKey())
            ->where(function ($query) use ($soon): void {
                $query->whereIn('status', [
                    PropertyStatus::Rejected->value,
                    PropertyStatus::ChangesRequested->value,
                    PropertyStatus::Expired->value,
                ])->orWhere(function ($query) use ($soon): void {
                    $query->where('status', PropertyStatus::Approved->value)
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '<=', $soon);
                });
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function attentionRow(Property $property): array
    {
        $reason = match (true) {
            $property->status === PropertyStatus::Rejected => 'rejected',
            $property->status === PropertyStatus::ChangesRequested => 'changes_requested',
            $property->status === PropertyStatus::Expired, $property->isExpired() => 'expired',
            default => 'expiring',
        };

        return [
            'id' => $property->id,
            'title' => $property->title,
            'status' => $property->status->value,
            'reason' => $reason,
            'note' => $property->status->isEditableByOwner() && $property->rejection_reason !== null
                ? str($property->rejection_reason)->limit(160)->toString()
                : null,
            'expires_at' => $property->expires_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buyer(User $user): array
    {
        $favouriteIds = Favourite::query()
            ->where('user_id', $user->getKey())
            ->latest()
            ->latest('id')
            ->limit(self::SAVED_PREVIEW * 3)
            ->pluck('property_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $visible = $favouriteIds === [] ? collect() : Property::query()
            ->publiclyVisible()
            ->whereIn('id', $favouriteIds)
            ->with(['coverImage', 'category', 'area', 'upazila', 'district', 'owner'])
            ->get()
            ->keyBy('id');

        $saved = collect($favouriteIds)
            ->map(fn (int $id): ?Property => $visible->get($id))
            ->filter()
            ->take(self::SAVED_PREVIEW)
            ->map(fn (Property $property): array => $this->card($property))
            ->values()
            ->all();

        return [
            'favourites_count' => $user->favourites()->count(),
            'saved' => $saved,
            'inquiries' => [
                'total' => $user->sentInquiries()->count(),
                'recent' => $user->sentInquiries()
                    ->with(['property' => fn ($query) => $query->withTrashed()->select('id', 'title'), 'seller:id,name'])
                    ->latest()
                    ->latest('id')
                    ->limit(self::RECENT_INQUIRIES)
                    ->get()
                    ->map(fn (Inquiry $inquiry): array => $this->inquiryRow($inquiry, $inquiry->seller->name))
                    ->all(),
            ],
        ];
    }

    /**
     * Never includes a phone number or email, only the counterpart's name.
     *
     * @return array<string, mixed>
     */
    private function inquiryRow(Inquiry $inquiry, string $counterpartName): array
    {
        return [
            'id' => $inquiry->getKey(),
            'status' => $inquiry->status->value,
            'counterpart_name' => $counterpartName,
            'property_title' => $inquiry->property->title,
            'message' => $inquiry->message === null ? null : str($inquiry->message)->limit(100)->toString(),
            'created_at' => $inquiry->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Property $property): array
    {
        $location = collect([$property->area, $property->upazila, $property->district])
            ->map(fn (Area|District|Upazila|null $row): ?string => $this->localizedName($row))
            ->filter()
            ->unique()
            ->implode(', ');

        return [
            'id' => $property->getKey(),
            'slug' => $property->slug,
            'title' => $property->title,
            'cover_url' => $this->thumbUrl($property->coverImage?->thumb_path),
            'monthly_rent' => $property->monthly_rent,
            'category_name' => $this->localizedName($property->category) ?? '',
            'location_label' => $location,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'size_sqft' => $property->size_sqft,
            'is_verified_owner' => $property->owner->isAdminVerified(),
        ];
    }
}
