<?php

namespace App\Policies;

use App\Enums\PlaceStatus;
use App\Models\Place;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The place database is managed by admins. A member can only withdraw their
 * own suggestion while it is still waiting for review; someone else's
 * suggestion is a 404 so its existence is never revealed.
 */
class PlacePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Place $place): bool
    {
        return $user->isAdmin();
    }

    /**
     * Any approved account may suggest a missing place.
     */
    public function suggest(User $user): bool
    {
        return $user->isApproved();
    }

    public function withdraw(User $user, Place $place): Response
    {
        if ($place->submitted_by !== $user->getKey()) {
            return Response::denyAsNotFound();
        }

        return $place->status === PlaceStatus::Pending
            ? Response::allow()
            : Response::deny(__('places.errors.cannot_withdraw'));
    }
}
