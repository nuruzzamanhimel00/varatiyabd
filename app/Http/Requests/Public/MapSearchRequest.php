<?php

namespace App\Http\Requests\Public;

use App\Services\Search\PropertyFilters;

/**
 * Parameters of the map data endpoint: the list filters plus an optional
 * `bounds` viewport ("south,west,north,east") for "search this area".
 * Strict: bad input is a 422 JSON response.
 */
class MapSearchRequest extends PropertySearchRequest
{
    protected bool $lenient = false;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'bounds' => ['nullable', 'string', 'regex:/^-?\d{1,3}(\.\d+)?(,-?\d{1,3}(\.\d+)?){3}$/'],
        ];
    }

    public function filters(): PropertyFilters
    {
        $input = $this->validInput();
        $bounds = $this->parseBounds($input['bounds'] ?? null);

        unset($input['bounds']);

        if ($bounds !== null) {
            $input['bounds'] = $bounds;
            $input['radius'] = null;

            if (! isset($input['lat'], $input['lng'])) {
                $input['lat'] = ($bounds['south'] + $bounds['north']) / 2;
                $input['lng'] = ($bounds['west'] + $bounds['east']) / 2;
            }
        }

        $input['sort'] ??= isset($input['lat']) ? 'nearest' : 'newest';

        return PropertyFilters::fromArray($input);
    }

    /**
     * @return array{south: float, west: float, north: float, east: float}|null
     */
    private function parseBounds(mixed $value): ?array
    {
        if (! is_string($value)) {
            return null;
        }

        [$south, $west, $north, $east] = array_map('floatval', explode(',', $value));

        $valid = $south >= -90 && $north <= 90 && $south < $north
            && $west >= -180 && $east <= 180 && $west < $east;

        return $valid ? ['south' => $south, 'west' => $west, 'north' => $north, 'east' => $east] : null;
    }
}
