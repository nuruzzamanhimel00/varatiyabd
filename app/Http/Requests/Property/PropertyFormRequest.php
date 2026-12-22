<?php

namespace App\Http\Requests\Property;

use App\Enums\Furnishing;
use App\Enums\TenantType;
use App\Models\Area;
use App\Models\Upazila;
use App\Services\ReferenceData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared validation of the listing form (create and update).
 * Authorization is decided by the concrete requests through PropertyPolicy.
 */
abstract class PropertyFormRequest extends FormRequest
{
    public const MIN_RENT = 500;

    public const MAX_MONEY = 10_000_000;

    /** Approximate Bangladesh bounding box. */
    public const LAT_MIN = 20.5;

    public const LAT_MAX = 26.7;

    public const LNG_MIN = 88.0;

    public const LNG_MAX = 92.7;

    private const BD_PHONE = '/^01[3-9]\d{8}$/';

    private const MONEY_FIELDS = ['monthly_rent', 'advance_rent', 'security_deposit', 'service_charge', 'utility_bill', 'other_charges'];

    private const NUMBER_FIELDS = ['size_sqft', 'bedrooms', 'bathrooms', 'balcony', 'floor_number', 'total_floors', 'latitude', 'longitude'];

    private const PHONE_FIELDS = ['contact_phone', 'whatsapp_number'];

    /**
     * Accept Bangla digits and thousands separators, and normalise phones to 01XXXXXXXXX.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach ([...self::MONEY_FIELDS, ...self::NUMBER_FIELDS, ...self::PHONE_FIELDS] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $value = self::latinDigits($value);

            if (in_array($field, self::MONEY_FIELDS, true)) {
                $value = str_replace(',', '', $value);
            }

            if (in_array($field, self::PHONE_FIELDS, true)) {
                $digits = preg_replace('/[\s\-()]/', '', $value) ?? $value;
                $value = (string) preg_replace('/^(?:\+?88)(?=01)/', '', $digits);
            }

            $merge[$field] = trim($value);
        }

        $attributes = $this->input('attributes');

        if (is_array($attributes)) {
            foreach ($this->attributeDefinitions() as $definition) {
                $value = $attributes[$definition['id']] ?? null;

                if (in_array($definition['type'], ['number', 'integer'], true) && is_string($value)) {
                    $attributes[$definition['id']] = trim(str_replace(',', '', self::latinDigits($value)));
                }
            }

            $merge['attributes'] = $attributes;
        }

        $this->merge($merge);
    }

    private static function latinDigits(string $value): string
    {
        return strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $money = ['nullable', 'integer', 'min:0', 'max:'.self::MAX_MONEY];
        $count = ['nullable', 'integer', 'min:0', 'max:200'];

        return [
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'category_id' => ['required', 'integer', Rule::exists('property_categories', 'id')->where('is_active', true)],
            'subcategory_id' => ['nullable', 'integer', Rule::exists('property_subcategories', 'id')
                ->where('category_id', $this->input('category_id'))
                ->where('is_active', true)],
            'size_sqft' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'monthly_rent' => ['required', 'integer', 'min:'.self::MIN_RENT, 'max:'.self::MAX_MONEY],
            'advance_rent' => $money,
            'security_deposit' => $money,
            'service_charge' => $money,
            'utility_bill' => $money,
            'other_charges' => $money,
            'rent_type' => ['nullable', Rule::in(['monthly'])],
            'available_from' => ['nullable', 'date'],
            'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')->where('division_id', $this->input('division_id'))->where('is_active', true)],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')->where('district_id', $this->input('district_id'))->where('is_active', true)],
            'upazila_id' => ['nullable', 'integer', Rule::exists('upazilas', 'id')->where('district_id', $this->input('district_id'))->where('is_active', true)],
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'id')->where('upazila_id', $this->input('upazila_id'))->where('is_active', true)],
            'road_address' => ['nullable', 'string', 'max:255'],
            'full_address' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:'.self::LAT_MIN.','.self::LAT_MAX],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:'.self::LNG_MIN.','.self::LNG_MAX],
            'contact_phone' => ['nullable', 'string', 'regex:'.self::BD_PHONE],
            'whatsapp_number' => ['nullable', 'string', 'regex:'.self::BD_PHONE],
            'show_phone' => ['nullable', 'boolean'],
            'bedrooms' => $count,
            'bathrooms' => $count,
            'balcony' => $count,
            'floor_number' => $count,
            'total_floors' => $count,
            'furnishing' => ['nullable', Rule::enum(Furnishing::class)],
            'tenant_type' => ['nullable', Rule::enum(TenantType::class)],
            'has_parking' => ['nullable', 'boolean'],
            'has_lift' => ['nullable', 'boolean'],
            'attributes' => ['nullable', 'array'],
            'submit' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('area_id') && ! $this->filled('upazila_id')) {
                    $validator->errors()->add('upazila_id', __('properties.errors.upazila_required'));
                }

                $this->rejectCityMismatch($validator);
                $this->rejectInapplicableAttributes($validator);

                foreach ($this->attributeDefinitions() as $definition) {
                    $value = $this->input("attributes.{$definition['id']}");

                    if ($value === null || $value === '') {
                        continue;
                    }

                    $valid = match ($definition['type']) {
                        'number', 'integer' => is_numeric($value) && $value >= 0 && $value <= 1_000_000_000,
                        'boolean' => in_array($value, [true, false, 1, 0, '1', '0'], true),
                        'select' => is_scalar($value) && in_array((string) $value, array_map(
                            fn (mixed $option): string => (string) (is_array($option) ? ($option['value'] ?? '') : $option),
                            (array) $definition['options'],
                        ), true),
                        default => is_string($value) && mb_strlen($value) <= 255,
                    };

                    if (! $valid) {
                        $validator->errors()->add("attributes.{$definition['id']}", __('properties.errors.attribute_invalid'));
                    }
                }
            },
        ];
    }

    /**
     * Listing columns from the validated input (no attributes, no flags).
     *
     * @return array<string, mixed>
     */
    public function propertyData(): array
    {
        $data = Arr::except($this->validated(), ['attributes', 'submit']);

        foreach (['show_phone', 'has_parking', 'has_lift'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $data[$flag] = (bool) $data[$flag];
            }
        }

        $data['rent_type'] ??= 'monthly';

        return $data;
    }

    /**
     * Attribute values keyed by definition id, limited to the chosen category.
     *
     * @return array<int, string|null>
     */
    public function attributeValues(): array
    {
        $values = [];

        foreach ($this->attributeDefinitions() as $definition) {
            $value = $this->input("attributes.{$definition['id']}");

            $values[$definition['id']] = match (true) {
                $value === null || $value === '' => null,
                $definition['type'] === 'boolean' => in_array($value, [true, 1, '1'], true) ? '1' : '0',
                default => (string) $value,
            };
        }

        return $values;
    }

    /**
     * Definitions of the chosen category that also apply to the chosen subcategory.
     *
     * @return list<array<string, mixed>>
     */
    private function attributeDefinitions(): array
    {
        return app(ReferenceData::class)->attributesFor($this->categoryId(), $this->subcategoryId());
    }

    /**
     * An upazila or area that is tied to a city must match the chosen city.
     * Upazilas and areas without a city (outside any seeded city) are accepted.
     */
    private function rejectCityMismatch(Validator $validator): void
    {
        if (! $this->filled('city_id') || $validator->errors()->has('city_id')) {
            return;
        }

        $cityId = (int) $this->input('city_id');

        foreach (['upazila_id' => Upazila::class, 'area_id' => Area::class] as $field => $model) {
            if (! $this->filled($field) || $validator->errors()->has($field)) {
                continue;
            }

            $linkedCity = $model::query()->whereKey((int) $this->input($field))->value('city_id');

            if ($linkedCity !== null && (int) $linkedCity !== $cityId) {
                $validator->errors()->add('city_id', __('properties.errors.city_mismatch'));

                return;
            }
        }
    }

    /**
     * A value for a category attribute that is scoped to other subcategories is an error.
     */
    private function rejectInapplicableAttributes(Validator $validator): void
    {
        $applicable = array_column($this->attributeDefinitions(), 'id');

        foreach (app(ReferenceData::class)->allAttributesOf($this->categoryId()) as $definition) {
            if (in_array($definition['id'], $applicable, true)) {
                continue;
            }

            $value = $this->input("attributes.{$definition['id']}");

            if ($value !== null && $value !== '') {
                $validator->errors()->add("attributes.{$definition['id']}", __('properties.errors.attribute_not_applicable'));
            }
        }
    }

    private function categoryId(): int
    {
        return (int) $this->input('category_id');
    }

    private function subcategoryId(): ?int
    {
        $subcategory = $this->input('subcategory_id');

        return is_numeric($subcategory) ? (int) $subcategory : null;
    }
}
