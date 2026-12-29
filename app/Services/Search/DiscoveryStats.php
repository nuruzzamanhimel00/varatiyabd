<?php

namespace App\Services\Search;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\User;
use App\Services\PropertySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Cached aggregates for the home page and the site menu. Counts use the shared visibility scope
 * and a short TTL; they refresh on their own as listings change status.
 *
 * @phpstan-type PlaceRow array{kind: string, slug: string, name_bn: string|null, name_en: string|null, parent_bn: string|null, parent_en: string|null, count: int, image: string|null}
 * @phpstan-type PlaceTile array{kind: string, slug: string, name: string, parent: string|null, count: int, image: string|null}
 */
final class DiscoveryStats
{
    private const TTL_SECONDS = 300;

    /** How many places are kept; callers take the first few. */
    private const PLACES = 12;

    /** Spare candidates for the selected listings, for when some are hidden or picked by hand. */
    private const FEATURED = 30;

    /**
     * Public listing count per category id.
     *
     * @return array<int, int>
     */
    public function categoryCounts(): array
    {
        return $this->counts('category_id', 'category-counts');
    }

    /**
     * Public listing count per subcategory id.
     *
     * @return array<int, int>
     */
    public function subcategoryCounts(): array
    {
        return $this->counts('subcategory_id', 'subcategory-counts');
    }

    /**
     * Total number of public listings.
     */
    public function publicTotal(): int
    {
        return Cache::remember('varatiya:discovery:public-total', self::TTL_SECONDS, fn (): int => Property::query()->publiclyVisible()->count());
    }

    /**
     * Totals for the numbers section of the home page. Accounts count only while approved.
     *
     * @return array{listings: int, owners: int, renters: int, areas: int, verified: int, rented: int}
     */
    public function communityCounts(): array
    {
        return Cache::remember('varatiya:discovery:community', self::TTL_SECONDS, function (): array {
            $accounts = fn (UserRole $role): Builder => User::query()
                ->where('status', UserStatus::Approved)
                ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('role', $role->value));

            return [
                'listings' => $this->publicTotal(),
                'owners' => $accounts(UserRole::Seller)->count(),
                'renters' => $accounts(UserRole::Buyer)->count(),
                'areas' => Property::query()->publiclyVisible()->distinct()->count('properties.area_id'),
                'verified' => $accounts(UserRole::Seller)->whereNotNull('admin_verified_at')->count(),
                'rented' => Property::query()->where('status', PropertyStatus::Rented)->count(),
            ];
        });
    }

    /**
     * Public listings per category id with a rent up to each of the given amounts.
     *
     * @param  list<int>  $rents  In rising order.
     * @return array<int, list<int>>
     */
    public function countsUpTo(array $rents): array
    {
        return Cache::remember('varatiya:discovery:rents:'.implode('-', $rents), self::TTL_SECONDS, function () use ($rents): array {
            $rows = $this->grouped('category_id')
                ->addSelect('properties.monthly_rent')
                ->groupBy('properties.monthly_rent')
                ->toBase()
                ->get();
            $counts = [];

            foreach ($rows as $row) {
                $counts[$row->category_id] ??= array_map(static fn (): int => 0, $rents);

                foreach ($rents as $index => $rent) {
                    if ($row->monthly_rent <= $rent) {
                        $counts[$row->category_id][$index] += (int) $row->total;
                    }
                }
            }

            return $counts;
        });
    }

    /**
     * Listings the home page shows when an admin picked none (or too few): with a cover photo,
     * verified owners first, then the newest. Ids only; {@see PropertySearch::featured()} checks
     * again that each one is still public.
     *
     * @return list<int>
     */
    public function featuredIds(): array
    {
        return Cache::remember('varatiya:discovery:featured', self::TTL_SECONDS, fn (): array => array_values(Property::query()
            ->publiclyVisible()
            ->whereHas('coverImage')
            ->join('users as owners', 'owners.id', '=', 'properties.user_id')
            ->orderByRaw('case when owners.admin_verified_at is null then 1 else 0 end')
            ->orderByDesc('properties.published_at')
            ->orderByDesc('properties.id')
            ->limit(self::FEATURED)
            ->pluck('properties.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all()));
    }

    /**
     * Areas with the most public listings, ready for landing page links.
     *
     * @return list<PlaceTile>
     */
    public function popularAreas(int $limit = 8): array
    {
        return $this->tiles(Cache::remember('varatiya:discovery:popular-areas', self::TTL_SECONDS, fn (): array => $this->areaRows(
            $this->grouped('area_id')->orderByDesc('total')->orderBy('properties.area_id')->limit(self::PLACES)->pluck('total', 'area_id')->all(),
        )), $limit);
    }

    /**
     * Areas that got a public listing most recently.
     *
     * @return list<PlaceTile>
     */
    public function recentAreas(int $limit = 8): array
    {
        return $this->tiles(Cache::remember('varatiya:discovery:recent-areas', self::TTL_SECONDS, fn (): array => $this->areaRows(
            $this->grouped('area_id')->selectRaw('max(properties.published_at) as latest')->orderByDesc('latest')->orderBy('properties.area_id')->limit(self::PLACES)->pluck('total', 'area_id')->all(),
        )), $limit);
    }

    /**
     * Districts with the most public listings.
     *
     * @return list<PlaceTile>
     */
    public function popularDistricts(int $limit = 8): array
    {
        return $this->tiles(Cache::remember('varatiya:discovery:popular-districts', self::TTL_SECONDS, function (): array {
            $counts = $this->grouped('district_id')->orderByDesc('total')->orderBy('properties.district_id')->limit(self::PLACES)->pluck('total', 'district_id')->all();
            $districts = District::query()->active()->whereIn('id', array_keys($counts))->get()->keyBy('id');
            $rows = [];

            foreach ($counts as $id => $count) {
                $district = $districts->get($id);

                if ($district !== null) {
                    $rows[] = [
                        'kind' => 'district', 'slug' => $district->slug,
                        'name_bn' => $district->name_bn, 'name_en' => $district->name_en,
                        'parent_bn' => null, 'parent_en' => null,
                        'count' => (int) $count, 'image' => null,
                    ];
                }
            }

            return $rows;
        }), $limit);
    }

    /**
     * @return array<int, int>
     */
    private function counts(string $column, string $key): array
    {
        return Cache::remember("varatiya:discovery:{$key}", self::TTL_SECONDS, fn (): array => $this->grouped($column)
            ->pluck('total', $column)
            ->map(fn (mixed $total): int => (int) $total)
            ->all());
    }

    /**
     * Public listings counted per value of a column.
     *
     * @return Builder<Property>
     */
    private function grouped(string $column): Builder
    {
        return Property::query()
            ->publiclyVisible()
            ->whereNotNull("properties.{$column}")
            ->select("properties.{$column}")
            ->selectRaw('count(*) as total')
            ->groupBy("properties.{$column}");
    }

    /**
     * @param  array<int|string, mixed>  $counts  Listings per area id, in display order.
     * @return list<PlaceRow>
     */
    private function areaRows(array $counts): array
    {
        $areas = Area::query()->active()->with('upazila:id,name_bn,name_en')->whereIn('id', array_keys($counts))->get()->keyBy('id');
        $rows = [];

        foreach ($counts as $id => $count) {
            $area = $areas->get($id);

            if ($area === null) {
                continue;
            }

            // The photo is a real one: the cover of the area's newest listing.
            $cover = Property::query()->publiclyVisible()->where('properties.area_id', $id)->whereHas('coverImage')
                ->with('coverImage')->orderByDesc('properties.published_at')->orderByDesc('properties.id')->first(['properties.id']);

            $rows[] = [
                'kind' => 'area', 'slug' => $area->slug,
                'name_bn' => $area->name_bn, 'name_en' => $area->name_en,
                'parent_bn' => $area->upazila?->name_bn, 'parent_en' => $area->upazila?->name_en,
                'count' => is_numeric($count) ? (int) $count : 0,
                'image' => $cover?->coverImage?->thumb_path,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<PlaceRow>  $rows
     * @return list<PlaceTile>
     */
    private function tiles(array $rows, int $limit): array
    {
        return array_map(static fn (array $row): array => [
            'kind' => $row['kind'],
            'slug' => $row['slug'],
            'name' => Localized::pick($row['name_bn'], $row['name_en']) ?? $row['slug'],
            'parent' => Localized::pick($row['parent_bn'], $row['parent_en']),
            'count' => $row['count'],
            'image' => Localized::fileUrl($row['image']),
        ], array_slice($rows, 0, $limit));
    }
}
