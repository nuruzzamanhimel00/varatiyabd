<?php

namespace App\Http\Resources\Public;

use App\Models\Property;
use Illuminate\Http\Request;

/**
 * A listing card plus its coordinates, for map markers and popups.
 */
class MapMarkerResource extends PropertyCardResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Property $property */
        $property = $this->resource;

        return [
            ...parent::toArray($request),
            'latitude' => $property->latitude,
            'longitude' => $property->longitude,
        ];
    }
}
