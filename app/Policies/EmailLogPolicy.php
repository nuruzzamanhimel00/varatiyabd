<?php

namespace App\Policies;

use App\Models\User;

/**
 * The email delivery log lists every recipient's address: admins only.
 */
class EmailLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
