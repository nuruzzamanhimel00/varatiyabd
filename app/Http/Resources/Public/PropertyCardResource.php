<?php

namespace App\Http\Resources\Public;

use App\Models\Property;
use App\Services\PropertySearch;
use App\Support\PropertyUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A listing card (the `PropertyCardData` TypeScript type). Public data only:
 * never a phone number, email or owner id.
 *
 * Expects the relations of {@see PropertySearch::cardRelations()}.
 */
class PropertyCardResource extends JsonResource
{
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
