<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

/**
 * Contact messages are for admins only.
 */
class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return $user->isAdmin();
    }

    public function download(User $user, ContactMessage $message): bool
    {
        return $user->isAdmin();
    }
}
