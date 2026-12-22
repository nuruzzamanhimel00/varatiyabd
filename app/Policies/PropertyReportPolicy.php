<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\User;

class PropertyReportPolicy
{
    /**
     * Anyone signed in may report a listing, except their own.
     */
    public function create(User $user, Property $property): bool
    {
        return $user->getKey() !== $property->user_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, PropertyReport $report): bool
    {
        return $user->isAdmin();
    }

    /**
     * Resolving or dismissing is a moderator action.
     */
    public function review(User $user, PropertyReport $report): bool
    {
        return $user->isAdmin();
    }
}
