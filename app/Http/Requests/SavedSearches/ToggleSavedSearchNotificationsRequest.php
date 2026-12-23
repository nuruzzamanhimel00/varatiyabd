<?php

namespace App\Http\Requests\SavedSearches;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ToggleSavedSearchNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'notify' => ['required', 'boolean'],
        ];
    }

    public function notify(): bool
    {
        return $this->boolean('notify');
    }
}
