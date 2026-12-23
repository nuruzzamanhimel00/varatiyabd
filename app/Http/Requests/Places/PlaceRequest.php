<?php

namespace App\Http\Requests\Places;

use App\Enums\PlaceSource;
use App\Models\Place;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin create / update of a place. A place is always one of the admin's own
 * sources here; `user_submitted` only comes from the public form.
 */
class PlaceRequest extends FormRequest
{
    use ValidatesPlaceFields;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalisePlaceInput();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $existing = $this->route('place');

        return [
            ...$this->placeFieldRules(),
            'district_id' => ['nullable', 'integer', Rule::exists('districts', 'id')],
            'upazila_id' => ['nullable', 'integer', Rule::exists('upazilas', 'id')->where('district_id', $this->input('district_id'))],
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')->where('upazila_id', $this->input('upazila_id'))],
            'source' => [$existing instanceof Place ? 'nullable' : 'required', Rule::in([PlaceSource::Manual->value, PlaceSource::Osm->value, PlaceSource::Import->value])],
            'source_note' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['sometimes', 'boolean'],
            'confirm_duplicate' => ['sometimes', 'boolean'],
        ];
    }
}
