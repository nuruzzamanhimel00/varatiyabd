<?php

namespace App\Http\Requests\Public;

use App\Enums\Furnishing;
use App\Enums\TenantType;
use App\Services\Map\MapSettings;
use App\Services\Search\PropertyFilters;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Public search parameters (list, landing pages, map search page).
 *
 * Decision: these are shareable GET URLs, so a bad parameter never produces an
 * error page. Invalid values are silently dropped and the valid ones still
 * apply; the JSON endpoint ({@see MapSearchRequest}) is strict and returns 422.
 */
class PropertySearchRequest extends FormRequest
{
    /**
     * Whether invalid parameters are dropped (true) or rejected with a 422 (false).
     */
    protected bool $lenient = true;

    /**
     * Top level parameters that failed validation (lenient mode drops them).
     *
     * @var list<string>
     */
    private array $rejected = [];

    /**
     * Numeric parameters that may arrive with Bangla digits or thousands separators.
     *
     * @var list<string>
     */
    private const NUMERIC = [
        'division', 'district', 'upazila', 'area', 'min_rent', 'max_rent', 'bedrooms', 'bathrooms',
        'min_size', 'max_size', 'radius', 'lat', 'lng', 'page', 'parking', 'lift', 'verified',
    ];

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
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:150', Rule::exists('property_categories', 'slug')],
            'subcategory' => ['nullable', 'string', 'max:150', Rule::exists('property_subcategories', 'slug')],
            'division' => ['nullable', 'integer', Rule::exists('divisions', 'id')],
            'district' => ['nullable', 'integer', Rule::exists('districts', 'id')],
            'upazila' => ['nullable', 'integer', Rule::exists('upazilas', 'id')],
            'area' => ['nullable', 'integer', Rule::exists('areas', 'id')],
            'min_rent' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'max_rent' => ['nullable', 'integer', 'min:0', 'max:100000000', $this->notBelow('min_rent')],
            'bedrooms' => ['nullable', 'integer', 'between:0,10'],
            'bathrooms' => ['nullable', 'integer', 'between:0,10'],
            'furnishing' => ['nullable', Rule::enum(Furnishing::class)],
            'tenant_type' => ['nullable', Rule::enum(TenantType::class)],
            'min_size' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_size' => ['nullable', 'integer', 'min:0', 'max:1000000', $this->notBelow('min_size')],
            'available_from' => ['nullable', 'date_format:Y-m-d'],
            'parking' => ['nullable', 'boolean'],
            'lift' => ['nullable', 'boolean'],
            'verified' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius' => ['nullable', 'integer', Rule::in(app(MapSettings::class)->radiusOptions())],
            'sort' => ['nullable', 'string', Rule::in(PropertyFilters::SORTS)],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }

    /**
     * Rule: the value may not be lower than another (numeric) parameter, when that one is set.
     */
    private function notBelow(string $other): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($other): void {
            $minimum = $this->input($other);

            if (is_numeric($minimum) && is_numeric($value) && (int) $value < (int) $minimum) {
                $fail("The {$attribute} field must not be lower than {$other}.");
            }
        };
    }

    /**
     * Accept Bangla digits and "28,000" style numbers.
     */
    protected function prepareForValidation(): void
    {
        $normalised = [];

        foreach (self::NUMERIC as $key) {
            $value = $this->query($key);

            if (is_string($value)) {
                $normalised[$key] = str_replace([',', ' '], '', strtr($value, array_combine(mb_str_split('০১২৩৪৫৬৭৮৯'), str_split('0123456789'))));
            }
        }

        $this->merge($normalised);
    }

    /**
     * Drop invalid parameters instead of failing the whole request.
     */
    protected function failedValidation(Validator $validator): void
    {
        if (! $this->lenient) {
            parent::failedValidation($validator);
        }

        $this->rejected = array_map(
            fn (int|string $key): string => Str::before((string) $key, '.'),
            array_keys($validator->errors()->messages()),
        );
    }

    /**
     * The criteria for this request, with invalid parameters removed.
     */
    public function filters(): PropertyFilters
    {
        return PropertyFilters::fromArray($this->validInput());
    }

    /**
     * Request input that passed validation (keys with errors are removed).
     *
     * @return array<string, mixed>
     */
    protected function validInput(): array
    {
        return Arr::except(Arr::only($this->all(), array_keys($this->rules())), $this->rejected);
    }
}
