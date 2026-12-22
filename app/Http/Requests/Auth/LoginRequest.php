<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Email + password sign-in for non-admin accounts with a per email+IP throttle
 * (5 attempts per minute). Admin accounts use {@see AdminLoginRequest}.
 *
 * Every failure (unknown email, wrong password, blocked account, wrong portal) returns the
 * same message so nothing about an account can be learned from the response.
 */
class LoginRequest extends FormRequest
{
    public const MAX_ATTEMPTS = 5;

    /** Caps guessing against one account from many IPs (a botnet never trips the per-IP key). */
    public const MAX_ATTEMPTS_PER_EMAIL_PER_HOUR = 30;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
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
     * Extra constraints a user must satisfy to sign in through this form.
     * Blocked accounts and admin accounts (who sign in through the admin
     * portal only) never match, so they fail like a wrong password.
     *
     * @return array<int, Closure(Builder<User>): mixed>
     */
    protected function constraints(): array
    {
        return [
            fn (Builder $query) => $query->where('status', '!=', UserStatus::Blocked->value),
            fn (Builder $query) => $query->whereDoesntHave(
                'roles',
                fn (Builder $roles) => $roles->where('role', UserRole::Admin->value),
            ),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = [
            'email' => $this->string('email')->toString(),
            'password' => $this->string('password')->toString(),
            ...$this->constraints(),
        ];

        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());
            RateLimiter::hit($this->emailThrottleKey(), 3600);
            $this->equaliseTiming();

            throw ValidationException::withMessages([
                'email' => __('account.auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    protected function ensureIsNotRateLimited(): void
    {
        $perIpLimited = RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS);
        $perEmailLimited = RateLimiter::tooManyAttempts($this->emailThrottleKey(), self::MAX_ATTEMPTS_PER_EMAIL_PER_HOUR);

        if (! $perIpLimited && ! $perEmailLimited) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(
            $perIpLimited ? RateLimiter::availableIn($this->throttleKey()) : 0,
            $perEmailLimited ? RateLimiter::availableIn($this->emailThrottleKey()) : 0,
        );

        throw ValidationException::withMessages([
            'email' => __('account.auth.throttle', [
                'seconds' => $seconds,
                'minutes' => (int) ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * An unknown email skips the password hash check, so a miss would answer much faster than a
     * wrong password. Spend the same hashing time to keep the two indistinguishable.
     */
    private function equaliseTiming(): void
    {
        $exists = User::query()
            ->where('email', $this->string('email')->toString())
            ->where(fn (Builder $query) => collect($this->constraints())->each(fn (Closure $constraint) => $constraint($query)))
            ->exists();

        if (! $exists) {
            Hash::make($this->string('password')->toString());
        }
    }

    protected function emailThrottleKey(): string
    {
        return 'login-email|'.Str::transliterate(Str::lower($this->string('email')->toString()));
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')->toString()).'|'.$this->ip());
    }
}
