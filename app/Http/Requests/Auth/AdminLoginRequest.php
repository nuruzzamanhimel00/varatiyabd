<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sign-in for the admin screen: only accounts holding the admin role match,
 * and they can sign in nowhere else. Everyone else fails exactly like a wrong
 * password.
 */
class AdminLoginRequest extends LoginRequest
{
    /**
     * @return array<int, Closure(Builder<User>): mixed>
     */
    protected function constraints(): array
    {
        return [
            fn (Builder $query) => $query->where('status', '!=', UserStatus::Blocked->value),
            fn (Builder $query) => $query->whereHas(
                'roles',
                fn (Builder $roles) => $roles->where('role', UserRole::Admin->value),
            ),
        ];
    }

    protected function throttleKey(): string
    {
        return 'admin|'.parent::throttleKey();
    }
}
