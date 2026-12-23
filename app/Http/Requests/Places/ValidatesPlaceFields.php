<?php

namespace App\Http\Requests\Places;

use App\Enums\PlaceCategory;
use App\Http\Requests\Property\PropertyFormRequest;
use Illuminate\Validation\Rule;

/**
 * Rules and input clean-up shared by the admin place form and the public
 * "suggest a place" form: names, category, address and Bangladesh coordinates.
 */
trait ValidatesPlaceFields
{
    /**
     * Trim text, turn empty names into null and accept Bangla digits in coordinates.
     */
    protected function normalisePlaceInput(): void
    {
        $merge = [];

        foreach (['name_bn', 'name_en', 'address'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $merge[$field] = trim($value) === '' ? null : trim($value);
            }
        }

        foreach (['latitude', 'longitude'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $merge[$field] = str_replace(',', '.', trim(strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'])));
            }
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function placeFieldRules(): array
    {
        return [
            'name_bn' => ['nullable', 'string', 'max:190', 'required_without:name_en'],
            'name_en' => ['nullable', 'string', 'max:190', 'required_without:name_bn'],
            'category' => ['required', Rule::enum(PlaceCategory::class)],
            'address' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LAT_MIN.','.PropertyFormRequest::LAT_MAX],
            'longitude' => ['required', 'numeric', 'between:'.PropertyFormRequest::LNG_MIN.','.PropertyFormRequest::LNG_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name_bn' => __('places.attributes.name_bn'),
            'name_en' => __('places.attributes.name_en'),
            'category' => __('places.attributes.category'),
            'address' => __('places.attributes.address'),
            'latitude' => __('places.attributes.latitude'),
            'longitude' => __('places.attributes.longitude'),
            'reason' => __('places.attributes.reason'),
            'file' => __('places.attributes.file'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitude.between' => __('places.errors.outside_bangladesh'),
            'longitude.between' => __('places.errors.outside_bangladesh'),
        ];
    }
}
