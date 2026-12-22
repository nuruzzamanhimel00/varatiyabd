<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;

class RequestPropertyChangesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('requestChanges', $this->route('property')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['message' => ['required', 'string', 'min:5', 'max:1000']];
    }
}
