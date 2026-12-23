<?php

namespace App\Policies;

use App\Models\User;

/**
 * Email templates are an admin-only tool. The checks are class-level: a
 * template is addressed by notification type, and may not exist as a row yet.
 */
class EmailTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
