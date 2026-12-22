<?php

namespace App\Http\Requests\Account;

use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Own-profile edit. Email, status and roles are deliberately not editable here.
 */
class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'phone' => is_string($phone) ? (User::normalizePhone($phone) ?? trim($phone)) : $phone,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $images = config('varatiya.uploads.images');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')->ignore($this->user()?->getKey())],
            'bio' => ['nullable', 'string', 'max:1000'],
            'locale' => ['required', 'string', Rule::in(Locale::supported())],
            'avatar' => [
                'nullable',
                'file',
                'image',
                'mimes:'.implode(',', $images['mimes']),
                'max:'.$images['max_kb'],
                'dimensions:min_width=100,min_height=100',
            ],
            'remove_avatar' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var array<string, string> $messages */
        $messages = __('account.validation');

        return $messages;
    }
}
