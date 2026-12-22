<?php

namespace App\Http\Requests\Property;

use App\Models\Property;

class StorePropertyRequest extends PropertyFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Property::class) ?? false;
    }
}
