<?php

namespace App\Http\Requests\Catalog;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for every catalog admin form. The route group already requires the
 * admin role; checking again here keeps the request safe on its own.
 */
abstract class AdminCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) === true;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $labels = [];

        foreach (['name_bn', 'name_en', 'slug', 'icon', 'key', 'label_bn', 'label_en', 'type', 'options', 'latitude', 'longitude', 'city_id', 'parent_id', 'direction', 'is_active'] as $field) {
            $labels[$field] = __("catalog.attributes.{$field}");
        }

        return $labels;
    }

    /**
     * Rules for the names shared by categories, subcategories and locations.
     *
     * @return array<string, list<string>>
     */
    protected function nameRules(): array
    {
        return [
            'name_bn' => ['required', 'string', 'max:120'],
            'name_en' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * Lower-case words joined by hyphens.
     */
    protected function slugFormat(): string
    {
        return 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
    }
}
