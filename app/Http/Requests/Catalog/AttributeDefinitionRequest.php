<?php

namespace App\Http\Requests\Catalog;

use App\Models\Property;
use App\Models\PropertyAttributeDefinition;
use App\Models\PropertyCategory;
use Closure;
use Illuminate\Validation\Rule;

class AttributeDefinitionRequest extends AdminCatalogRequest
{
    /**
     * Field types the property form knows how to render.
     *
     * @var list<string>
     */
    public const TYPES = ['text', 'number', 'select', 'boolean'];

    /**
     * Keys that would clash with real columns on `properties`.
     *
     * @var list<string>
     */
    private const RESERVED_KEYS = [
        'id', 'status', 'floor', 'size', 'rent', 'parking', 'lift', 'furnished',
        'advance', 'deposit', 'price', 'area', 'location', 'category', 'subcategory',
    ];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PropertyCategory $category */
        $category = $this->route('category');
        $creating = ! $this->route('attribute') instanceof PropertyAttributeDefinition;
        $isSelect = $this->input('type') === 'select';

        return [
            'key' => $creating
                ? [
                    'required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/',
                    Rule::notIn($this->reservedKeys()),
                    Rule::unique('property_attribute_definitions', 'key')->where('category_id', $category->id),
                ]
                : ['prohibited'],
            'label_bn' => ['required', 'string', 'max:120'],
            'label_en' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(self::TYPES)],
            'options' => $isSelect ? ['required', 'array', 'min:1', 'max:30'] : ['nullable', 'prohibited_unless:type,select', 'array'],
            'options.*.value' => $isSelect
                ? ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9_-]*$/', $this->distinctOptionValues()]
                : ['prohibited'],
            'options.*.label_bn' => $isSelect ? ['required', 'string', 'max:120'] : ['prohibited'],
            'options.*.label_en' => $isSelect ? ['required', 'string', 'max:120'] : ['prohibited'],
            'subcategory_ids' => ['nullable', 'array', 'max:50'],
            'subcategory_ids.*' => ['integer', 'distinct', Rule::exists('property_subcategories', 'id')->where('category_id', $category->id)],
            'is_required' => ['sometimes', 'boolean'],
            'is_filterable' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return list<string>
     */
    private function reservedKeys(): array
    {
        return array_values([...self::RESERVED_KEYS, ...(new Property)->getFillable()]);
    }

    /**
     * Option values must not repeat within one definition.
     */
    private function distinctOptionValues(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $values = collect((array) $this->input('options'))->pluck('value');

            if ($values->filter(fn ($candidate): bool => $candidate === $value)->count() > 1) {
                $fail(__('catalog.validation.duplicate_option'));
            }
        };
    }
}
