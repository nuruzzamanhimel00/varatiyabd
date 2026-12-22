<?php

namespace App\Observers;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Services\Seo\Sitemap;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Drops the cached sitemap whenever a listing's public visibility or its
 * public URL may have changed (approved, rejected, rented, archived, deleted,
 * restored, moved, renamed). Runs after the surrounding transaction commits so
 * a concurrent request cannot re-cache the pre-change state.
 */
class PropertySitemapObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * Columns that decide where (or whether) an approved listing is listed.
     *
     * @var list<string>
     */
    private const LISTING_COLUMNS = ['slug', 'user_id', 'expires_at', 'category_id', 'division_id', 'district_id', 'upazila_id', 'area_id'];

    public function created(Property $property): void
    {
        if ($property->status === PropertyStatus::Approved) {
            Sitemap::flush();
        }
    }

    public function updated(Property $property): void
    {
        $isApproved = $property->status === PropertyStatus::Approved;

        if ($property->wasChanged('status') || ($isApproved && $property->wasChanged(self::LISTING_COLUMNS))) {
            Sitemap::flush();
        }
    }

    public function deleted(Property $property): void
    {
        Sitemap::flush();
    }

    public function restored(Property $property): void
    {
        Sitemap::flush();
    }
}
