<?php

namespace App\Http\Requests\Catalog;

use App\Models\PropertyCategory;
use App\Models\PropertySubcategory;
use Illuminate\Validation\Rule;

class SubcategoryRequest extends AdminCatalogRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PropertyCategory $category */
        $category = $this->route('category');
        /** @var PropertySubcategory|null $subcategory */
        $subcategory = $this->route('subcategory');

        return [
            ...$this->nameRules(),
            'slug' => [
                'nullable', 'string', 'max:150', $this->slugFormat(),
                Rule::unique('property_subcategories', 'slug')->where('category_id', $category->id)->ignore($subcategory?->id),
            ],
            'icon' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z][A-Za-z0-9]*$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
