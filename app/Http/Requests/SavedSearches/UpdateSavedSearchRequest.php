<?php

namespace App\Http\Requests\SavedSearches;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSavedSearchRequest extends FormRequest
{
    public const NAME_MAX = 120;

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
            'name' => ['required', 'string', 'max:'.self::NAME_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('saved_searches.validation.name_required'),
            'name.max' => __('saved_searches.validation.name_max', ['max' => self::NAME_MAX]),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim(strip_tags($this->input('name')))]);
        }
    }

    public function name(): string
    {
        return (string) $this->validated('name');
    }
}
