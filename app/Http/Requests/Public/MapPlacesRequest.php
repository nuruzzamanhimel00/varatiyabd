<?php

namespace App\Http\Requests\Public;

use App\Enums\PlaceCategory;
use Illuminate\Foundation\Http\FormRequest;

/**
 * `bounds` is the visible map ("south,west,north,east"), `categories` a comma list.
 */
class MapPlacesRequest extends FormRequest
{
    use FailsAsJson;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bounds' => ['required', 'string', 'regex:/^-?\d{1,3}(\.\d+)?(,-?\d{1,3}(\.\d+)?){3}$/D'],
            'categories' => ['required', 'string', 'max:300', 'regex:/^[a-z_]+(,[a-z_]+)*$/D'],
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float} South, west, north, east.
     */
    public function bounds(): array
    {
        $bounds = array_map(floatval(...), explode(',', (string) $this->validated('bounds')));

        return [$bounds[0], $bounds[1] ?? 0.0, $bounds[2] ?? 0.0, $bounds[3] ?? 0.0];
    }

    /**
     * Known categories only.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        return array_values(array_intersect(explode(',', (string) $this->validated('categories')), PlaceCategory::values()));
    }
}
