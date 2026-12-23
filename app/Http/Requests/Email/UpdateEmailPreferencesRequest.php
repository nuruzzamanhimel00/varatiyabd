<?php

namespace App\Http\Requests\Email;

use App\Enums\EmailCategory;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A user's own optional email categories. The endpoint only ever touches the
 * signed-in user, so one user cannot edit another's choices. Mandatory mail
 * cannot be sent here: an unknown key (including `mandatory`) is rejected.
 */
class UpdateEmailPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'preferences' => ['required', 'array:'.implode(',', $this->categoryKeys())],
        ];

        foreach ($this->categoryKeys() as $key) {
            $rules["preferences.{$key}"] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, bool>
     */
    public function choices(): array
    {
        $choices = [];

        foreach ($this->categoryKeys() as $key) {
            if ($this->has("preferences.{$key}")) {
                $choices[$key] = $this->boolean("preferences.{$key}");
            }
        }

        return $choices;
    }

    /**
     * @return list<string>
     */
    private function categoryKeys(): array
    {
        return array_map(fn (EmailCategory $category): string => $category->value, EmailCategory::optional());
    }
}
