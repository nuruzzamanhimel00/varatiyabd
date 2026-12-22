<?php

namespace App\Http\Resources\Public;

use App\Models\Property;
use App\Services\FavouriteLookup;
use App\Services\PropertySearch;
use App\Support\PropertyUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A listing card (the `PropertyCardData` TypeScript type). Public data only:
 * never a phone number, email or owner id.
 *
 * Expects the relations of {@see PropertySearch::cardRelations()}.
 *
 * This is the single source of truth for card data (home, lists, landing
 * pages, map, nearby, favourites). `favourited` says whether the signed-in
 * viewer saved the listing; build whole pages with {@see self::list()} or
 * {@see self::paginated()} so it costs one query per request, not one per card.
 */
class PropertyCardResource extends JsonResource
{
    private bool $favourited = false;

    public function favourited(bool $favourited = true): static
    {
        $this->favourited = $favourited;

        return $this;
    }

    /**
     * Cards for a set of listings, with the viewer's favourites in ONE query.
     *
     * @param  iterable<Property>  $properties
     * @return list<array<string, mixed>>
     */
    public static function list(Request $request, iterable $properties): array
    {
        $models = [];

        foreach ($properties as $property) {
            $models[] = $property;
        }

        $saved = app(FavouriteLookup::class)->among(
            $request->user(),
            array_map(fn (Property $property): int => $property->id, $models),
        );

        return array_map(
            fn (Property $property): array => static::make($property)
                ->favourited(isset($saved[$property->id]))
                ->resolve($request),
            $models,
        );
    }

    /**
     * Replace a page of listings with their cards (same single query).
     *
     * @param  LengthAwarePaginator<int, Property>  $paginator
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public static function paginated(Request $request, LengthAwarePaginator $paginator): LengthAwarePaginator
    {
        $cards = static::list($request, $paginator->getCollection());

        /** @var LengthAwarePaginator<int, array<string, mixed>> $paginator */
        $paginator = $paginator->setCollection(collect($cards));

        return $paginator;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Property $property */
        $property = $this->resource;

        $card = [
            'id' => $property->id,
            'slug' => PropertyUrl::segment($property),
            'title' => $property->title,
            'cover_url' => Localized::fileUrl($property->coverImage?->thumb_path),
            'monthly_rent' => $property->monthly_rent,
            'category_name' => Localized::name($property->category) ?? '',
            'location_label' => self::locationLabel($property),
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'size_sqft' => $property->size_sqft,
            'is_verified_owner' => $property->owner?->isAdminVerified() ?? false,
            'favourited' => $this->favourited,
        ];

        if (array_key_exists('distance_km', $property->getAttributes())) {
            $distance = $property->getAttribute('distance_km');
            $card['distance_km'] = is_numeric($distance) ? round((float) $distance, 1) : null;
        }

        return $card;
    }

    /**
     * "Area, Upazila, District" in the current locale, without repeats.
     */
    public static function locationLabel(Property $property): string
    {
        $parts = array_filter([
            Localized::name($property->area),
            Localized::name($property->upazila),
            Localized::name($property->district),
        ]);

        return implode(', ', array_values(array_unique($parts)));
    }
}
