<?php

namespace App\Http\Requests\SavedSearches;

use App\Models\SavedSearch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSavedSearchRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:'.UpdateSavedSearchRequest::NAME_MAX],
            'source' => ['nullable', Rule::in([SavedSearch::SOURCE_LIST, SavedSearch::SOURCE_MAP])],
            'criteria' => ['required', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => __('saved_searches.validation.name_max', ['max' => UpdateSavedSearchRequest::NAME_MAX]),
            'criteria.required' => __('saved_searches.validation.empty'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim(strip_tags($this->input('name')))]);
        }
    }

    /**
     * The (optional) custom name, null when blank.
     */
    public function customName(): ?string
    {
        $name = $this->validated('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    public function source(): string
    {
        return $this->validated('source') === SavedSearch::SOURCE_MAP ? SavedSearch::SOURCE_MAP : SavedSearch::SOURCE_LIST;
    }

    /**
     * Raw (not yet normalised) filter input.
     *
     * @return array<array-key, mixed>
     */
    public function rawCriteria(): array
    {
        $criteria = $this->validated('criteria');

        return is_array($criteria) ? $criteria : [];
    }
}
