<?php

namespace App\Services\Places;

use App\Enums\PlaceStatus;
use App\Models\Place;
use App\Services\Search\GeoDistance;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds places that are probably the same landmark (SRS 7.10 "Search Duplicate
 * Places"): the same normalised name within a few hundred metres, or the same
 * normalised name in the same area. Only live rows (pending or verified) count;
 * rejected and archived places are ignored.
 */
final class PlaceDuplicates
{
    private const CANDIDATE_LIMIT = 200;

    /**
     * Lower-case a name and drop spaces and punctuation, so "Dhaka Medical
     * College." and "dhaka  medical-college" compare equal. Bangla letters and
     * their vowel signs are kept.
     */
    public static function normalise(?string $name): string
    {
        $lower = mb_strtolower(trim((string) $name));

        return (string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', $lower);
    }

    /**
     * Both names of a place, normalised, empty ones dropped.
     *
     * @return list<string>
     */
    public static function keys(?string $nameBn, ?string $nameEn): array
    {
        return array_values(array_filter(
            array_unique([self::normalise($nameBn), self::normalise($nameEn)]),
            fn (string $key): bool => $key !== '',
        ));
    }

    /**
     * Whether two places share a normalised name.
     */
    public static function sameName(?string $nameBn, ?string $nameEn, Place $other): bool
    {
        return array_intersect(self::keys($nameBn, $nameEn), self::keys($other->name_bn, $other->name_en)) !== [];
    }

    /**
     * @return list<array{place: Place, distance_m: int, reason: 'nearby'|'same_area'}>
     */
    public function find(?string $nameBn, ?string $nameEn, float $latitude, float $longitude, ?int $areaId = null, ?int $ignoreId = null): array
    {
        if (self::keys($nameBn, $nameEn) === []) {
            return [];
        }

        $found = [];
        $radiusMetres = (int) config('places.duplicate_radius_m', 300);

        foreach ($this->nearbyCandidates($latitude, $longitude, $radiusMetres, $ignoreId) as $place) {
            $distance = (int) round(GeoDistance::between($latitude, $longitude, $place->latitude, $place->longitude) * 1000);

            if ($distance <= $radiusMetres && self::sameName($nameBn, $nameEn, $place)) {
                $found[$place->id] = ['place' => $place, 'distance_m' => $distance, 'reason' => 'nearby'];
            }
        }

        if ($areaId !== null) {
            foreach ($this->areaCandidates($areaId, $ignoreId) as $place) {
                if (isset($found[$place->id]) || ! self::sameName($nameBn, $nameEn, $place)) {
                    continue;
                }

                $distance = (int) round(GeoDistance::between($latitude, $longitude, $place->latitude, $place->longitude) * 1000);
                $found[$place->id] = ['place' => $place, 'distance_m' => $distance, 'reason' => 'same_area'];
            }
        }

        usort($found, fn (array $a, array $b): int => $a['distance_m'] <=> $b['distance_m']);

        return $found;
    }

    /**
     * @return Collection<int, Place>
     */
    private function nearbyCandidates(float $latitude, float $longitude, int $radiusMetres, ?int $ignoreId): Collection
    {
        $box = GeoDistance::boundingBox($latitude, $longitude, $radiusMetres / 1000);

        return Place::query()
            ->whereIn('status', $this->liveStatuses())
            ->withinBounds($box['south'], $box['north'], $box['west'], $box['east'])
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->limit(self::CANDIDATE_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, Place>
     */
    private function areaCandidates(int $areaId, ?int $ignoreId): Collection
    {
        return Place::query()
            ->whereIn('status', $this->liveStatuses())
            ->where('area_id', $areaId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->limit(self::CANDIDATE_LIMIT)
            ->get();
    }

    /**
     * @return list<string>
     */
    private function liveStatuses(): array
    {
        return [PlaceStatus::Pending->value, PlaceStatus::Verified->value];
    }
}
