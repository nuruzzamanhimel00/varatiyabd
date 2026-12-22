<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Validation\Rule;

class MoveRequest extends AdminCatalogRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['direction' => ['required', Rule::in(['up', 'down'])]];
    }
}
