<?php

namespace App\Services\Geocoding;

use App\Http\Resources\Public\Localized;
use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\Place;
use App\Models\Upazila;
use App\Services\Places\PlaceSuggestions;
use App\Services\Search\GeoDistance;
use App\Support\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * "Where do you want to look?" on the map search page: our own regions and
 * verified places first, then roads and addresses from {@see PhotonGeocoder}.
 *
 * @phpstan-type Hit array<string, string|int|float|null>
 */
final readonly class MapPlaceSearch
{
    /** With at least this many own results, addresses are not looked up. */
    public const ENOUGH = 5;

    private const PER_LEVEL = 3;

    private const PLACES = 6;

    private const ADDRESSES = 6;

    /** An address this close to an own result with the same name is the same thing. */
    private const DUPLICATE_KM = 3.0;

    public function __construct(
        private PlaceSuggestions $places,
        private PhotonGeocoder $photon,
    ) {}

    /**
     * Regions (division to area) and verified places whose name contains the text.
     *
     * @return list<Hit>
     */
    public function own(string $text): array
    {
        $text = mb_substr(trim($text), 0, (int) config('places.autocomplete.max_chars', 60));

        if (mb_strlen($text) < (int) config('places.autocomplete.min_chars', 2)) {
            return [];
        }

        return [
            ...$this->areas($text),
            ...$this->upazilas($text),
            ...$this->districts($text),
            ...$this->divisions($text),
            ...$this->places->search($text, self::PLACES)->map(fn (Place $place): array => [
                'kind' => 'place',
                'id' => $place->id,
                'name' => $place->displayName(Locale::current()),
                'detail' => Localized::name($place->area ?? $place->upazila ?? $place->district),
                'category' => $place->category->value,
                'latitude' => $place->latitude,
                'longitude' => $place->longitude,
            ])->values()->all(),
        ];
    }

    /**
     * Whether looking up roads and addresses is worth a second request.
     *
     * @param  list<Hit>  $own
     */
    public function wantsAddresses(string $text, array $own): bool
    {
        return $this->photon->enabled()
            && count($own) < self::ENOUGH
            && mb_strlen(trim($text)) >= PhotonGeocoder::MIN_CHARS;
    }

    /**
     * Roads and addresses that are not among our own results already.
     *
     * @return list<Hit>
     */
    public function addresses(string $text): array
    {
        $own = $this->own($text);

        if (! $this->wantsAddresses($text, $own)) {
            return [];
        }

        $hits = [];

        foreach ($this->photon->search(mb_substr($text, 0, 60), Locale::current()) as $address) {
            if (! $this->known($address['name'], $address['latitude'], $address['longitude'], $own)) {
                $hits[] = ['kind' => 'address', ...$address];
            }
        }

        return array_slice($hits, 0, self::ADDRESSES);
    }

    /**
     * @param  list<Hit>  $own
     */
    private function known(string $name, float $latitude, float $longitude, array $own): bool
    {
        foreach ($own as $hit) {
            if ($hit['name'] === $name && $hit['latitude'] !== null && $hit['longitude'] !== null
                && GeoDistance::between((float) $hit['latitude'], (float) $hit['longitude'], $latitude, $longitude) < self::DUPLICATE_KM) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<Hit>
     */
    private function areas(string $text): array
    {
        return array_values($this->matching(Area::query(), $text)
            ->with('upazila.district')
            ->get()
            ->map(fn (Area $area): array => $this->region(
                'area', $area, $area->upazila,
                [$area->upazila?->district?->division_id, $area->upazila?->district_id, $area->upazila_id, $area->id],
                $area->latitude, $area->longitude,
            ))->all());
    }

    /**
     * @return list<Hit>
     */
    private function upazilas(string $text): array
    {
        return array_values($this->matching(Upazila::query(), $text)
            ->with('district')
            ->withAvg('areas', 'latitude')->withAvg('areas', 'longitude')
            ->get()
            ->map(fn (Upazila $upazila): array => $this->region(
                'upazila', $upazila, $upazila->district,
                [$upazila->district?->division_id, $upazila->district_id, $upazila->id, null],
                $upazila->getAttribute('areas_avg_latitude'), $upazila->getAttribute('areas_avg_longitude'),
            ))->all());
    }

    /**
     * @return list<Hit>
     */
    private function districts(string $text): array
    {
        return array_values($this->matching(District::query(), $text)
            ->with('division')
            ->withAvg('cities', 'latitude')->withAvg('cities', 'longitude')
            ->get()
            ->map(fn (District $district): array => $this->region(
                'district', $district, $district->division,
                [$district->division_id, $district->id, null, null],
                $district->getAttribute('cities_avg_latitude'), $district->getAttribute('cities_avg_longitude'),
            ))->all());
    }

    /**
     * @return list<Hit>
     */
    private function divisions(string $text): array
    {
        return array_values($this->matching(Division::query(), $text)
            ->get()
            ->map(fn (Division $division): array => $this->region(
                'division', $division, null, [$division->id, null, null, null], null, null,
            ))->all());
    }

    /**
     * Active rows whose Bangla or English name contains the text, best match first.
     *
     * @template TModel of Area|Upazila|District|Division
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function matching(Builder $query, string $text): Builder
    {
        $escaped = Place::escapeLike($text);

        return $query
            ->where('is_active', true)
            ->where(function (Builder $query) use ($escaped): void {
                $query->whereRaw("name_en like ? escape '!'", ["%{$escaped}%"])
                    ->orWhereRaw("name_bn like ? escape '!'", ["%{$escaped}%"]);
            })
            ->orderByRaw("case when name_en like ? escape '!' or name_bn like ? escape '!' then 0 else 1 end", ["{$escaped}%", "{$escaped}%"])
            ->orderBy('name_en')
            ->orderBy('id')
            ->limit(self::PER_LEVEL);
    }

    /**
     * @param  array{0: int|null, 1: int|null, 2: int|null, 3: int|null}  $ids  Division, district, upazila, area.
     * @return Hit
     */
    private function region(string $level, Model $region, ?Model $parent, array $ids, mixed $latitude, mixed $longitude): array
    {
        $located = is_numeric($latitude) && is_numeric($longitude);

        return [
            'kind' => 'region',
            'level' => $level,
            'name' => Localized::name($region) ?? '',
            'detail' => Localized::name($parent),
            'division' => $ids[0],
            'district' => $ids[1],
            'upazila' => $ids[2],
            'area' => $ids[3],
            'latitude' => $located ? round((float) $latitude, 6) : null,
            'longitude' => $located ? round((float) $longitude, 6) : null,
        ];
    }
}
