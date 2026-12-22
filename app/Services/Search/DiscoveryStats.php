<?php

namespace App\Services\Search;

use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\Property;
use Illuminate\Support\Facades\Cache;

/**
 * Cached aggregates for the home page. Counts use the shared visibility scope
 * and a short TTL; they refresh on their own as listings change status.
 */
final class DiscoveryStats
{
    private const TTL_SECONDS = 300;

    /**
     * Public listing count per category id.
     *
     * @return array<int, int>
     */
    public function categoryCounts(): array
    {
        return Cache::remember('varatiya:discovery:category-counts', self::TTL_SECONDS, fn (): array => Property::query()
            ->publiclyVisible()
            ->selectRaw('properties.category_id, count(*) as total')
            ->groupBy('properties.category_id')
            ->pluck('total', 'category_id')
            ->map(fn (mixed $total): int => (int) $total)
            ->all());
    }

    /**
     * Total number of public listings.
     */
    public function publicTotal(): int
    {
        return Cache::remember('varatiya:discovery:public-total', self::TTL_SECONDS, fn (): int => Property::query()->publiclyVisible()->count());
    }

    /**
     * Areas with the most public listings, ready for landing page links.
     *
     * @return list<array{kind: string, slug: string, name: string, parent: string|null, count: int}>
     */
    public function popularAreas(int $limit = 8): array
    {
        $rows = Cache::remember("varatiya:discovery:popular-areas:{$limit}", self::TTL_SECONDS, fn (): array => Property::query()
            ->publiclyVisible()
            ->whereNotNull('properties.area_id')
            ->selectRaw('properties.area_id, count(*) as total')
            ->groupBy('properties.area_id')
            ->orderByDesc('total')
            ->orderBy('properties.area_id')
            ->limit($limit)
            ->pluck('total', 'area_id')
            ->map(fn (mixed $total): int => (int) $total)
            ->all());

        if ($rows === []) {
            return [];
        }

        $areas = Area::query()->with('upazila:id,name_bn,name_en')->whereIn('id', array_keys($rows))->get()->keyBy('id');
        $popular = [];

        foreach ($rows as $areaId => $count) {
            $area = $areas->get($areaId);

            if ($area === null) {
                continue;
            }

            $popular[] = [
                'kind' => 'area',
                'slug' => $area->slug,
                'name' => Localized::name($area) ?? $area->slug,
                'parent' => Localized::name($area->upazila),
                'count' => $count,
            ];
        }

        return $popular;
    }
}
