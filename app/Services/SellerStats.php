<?php

namespace App\Services;

use App\Enums\PropertyStatus;
use App\Models\Favourite;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Numbers for the seller dashboard (SRS 10.3). Pure queries over the seller's
 * own, non-deleted listings; aggregates only, never who viewed or saved.
 */
class SellerStats
{
    public const WINDOW_DAYS = 30;

    public const TOP_LISTINGS = 5;

    /**
     * @return array{
     *     totals: array{views: int, inquiries: int, favourites: int, active_listings: int, pending_listings: int},
     *     last_30_days: array{views: int, inquiries: int, favourites: int},
     *     top_properties: list<array{id: int, title: string, slug: string, views: int, views_30d: int, inquiries: int, favourites: int}>
     * }
     */
    public static function for(User $seller): array
    {
        $since = now()->subDays(self::WINDOW_DAYS);
        $propertyIds = Property::query()->where('user_id', $seller->getKey())->select('id');

        $views = fn (): Builder => PropertyView::query()->whereIn('property_id', $propertyIds);
        $inquiries = fn (): Builder => Inquiry::query()
            ->where('seller_id', $seller->getKey())
            ->whereIn('property_id', $propertyIds);
        $favourites = fn (): Builder => Favourite::query()->whereIn('property_id', $propertyIds);

        $top = Property::query()
            ->where('user_id', $seller->getKey())
            ->withCount([
                'views as views_total_count',
                'views as views_30d_count' => fn (Builder $query) => $query->where('viewed_at', '>=', $since),
                'inquiries',
                'favourites',
            ])
            ->orderByDesc('views_total_count')
            ->orderBy('id')
            ->limit(self::TOP_LISTINGS)
            ->get();

        return [
            'totals' => [
                'views' => $views()->count(),
                'inquiries' => $inquiries()->count(),
                'favourites' => $favourites()->count(),
                'active_listings' => self::countByStatus($seller, PropertyStatus::Approved),
                'pending_listings' => self::countByStatus($seller, PropertyStatus::Pending),
            ],
            'last_30_days' => [
                'views' => $views()->where('viewed_at', '>=', $since)->count(),
                'inquiries' => $inquiries()->where('created_at', '>=', $since)->count(),
                'favourites' => $favourites()->where('created_at', '>=', $since)->count(),
            ],
            'top_properties' => array_values($top->map(fn (Property $property): array => [
                'id' => $property->id,
                'title' => $property->title,
                'slug' => $property->slug,
                'views' => (int) $property->getAttribute('views_total_count'),
                'views_30d' => (int) $property->getAttribute('views_30d_count'),
                'inquiries' => (int) $property->getAttribute('inquiries_count'),
                'favourites' => (int) $property->getAttribute('favourites_count'),
            ])->all()),
        ];
    }

    private static function countByStatus(User $seller, PropertyStatus $status): int
    {
        return Property::query()
            ->where('user_id', $seller->getKey())
            ->where('status', $status->value)
            ->count();
    }
}
