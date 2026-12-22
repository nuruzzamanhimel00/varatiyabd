<?php

namespace App\Http\Requests\Catalog;

class ToggleActiveRequest extends AdminCatalogRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
