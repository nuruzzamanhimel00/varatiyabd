<?php

namespace App\Http\Requests\Catalog;

use App\Models\PropertyCategory;
use Illuminate\Validation\Rule;

class CategoryRequest extends AdminCatalogRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PropertyCategory|null $category */
        $category = $this->route('category');

        return [
            ...$this->nameRules(),
            'slug' => ['nullable', 'string', 'max:150', $this->slugFormat(), Rule::unique('property_categories', 'slug')->ignore($category?->id)],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z][A-Za-z0-9]*$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
