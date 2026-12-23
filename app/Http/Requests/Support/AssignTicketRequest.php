<?php

namespace App\Http\Requests\Support;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * The assignee must be an approved admin.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'admin_id' => ['required', 'integer', Rule::exists('users', 'id')->where(
                fn ($query) => $query
                    ->where('status', UserStatus::Approved->value)
                    ->whereIn('id', fn ($roles) => $roles->select('user_id')->from('user_roles')->where('role', UserRole::Admin->value)),
            )],
        ];
    }

    public function assignee(): User
    {
        return User::query()->findOrFail((int) $this->validated('admin_id'));
    }
}
