<?php

namespace App\Policies;

use App\Models\CmsPage;
use App\Models\User;

/**
 * Information pages are managed by admins only.
 */
class CmsPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, CmsPage $page): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, CmsPage $page): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, CmsPage $page): bool
    {
        return $user->isAdmin();
    }
}
