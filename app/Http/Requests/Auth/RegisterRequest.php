<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Self-service sign-up. Status and roles are never read from the request
 * apart from the account type, which can only map to seller and/or buyer.
 */
class RegisterRequest extends FormRequest
{
    /** @var list<string> */
    public const ACCOUNT_TYPES = ['seller', 'buyer', 'both'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
            'phone' => is_string($this->input('phone'))
                ? (User::normalizePhone($this->input('phone')) ?? trim($this->input('phone')))
                : $this->input('phone'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'account_type' => ['required', 'string', Rule::in(self::ACCOUNT_TYPES)],
            'terms' => ['accepted'],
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

    /**
     * Roles implied by the chosen account type. Admin can never appear here.
     *
     * @return list<UserRole>
     */
    public function roles(): array
    {
        return match ($this->string('account_type')->toString()) {
            'seller' => [UserRole::Seller],
            'buyer' => [UserRole::Buyer],
            'both' => [UserRole::Seller, UserRole::Buyer],
            default => [],
        };
    }
}
