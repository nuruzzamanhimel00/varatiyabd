<?php

namespace App\Http\Requests\Places;

use Illuminate\Foundation\Http\FormRequest;

class PlaceImportCommitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'size:40'],
            'mark_verified' => ['sometimes', 'boolean'],
            'confirm_licensed' => ['sometimes', 'boolean'],
        ];
    }
}
