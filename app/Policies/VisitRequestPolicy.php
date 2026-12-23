<?php

namespace App\Policies;

use App\Enums\VisitStatus;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Auth\Access\Response;

class VisitRequestPolicy
{
    /**
     * Anyone signed in may ask for a visit, except to their own listing.
     */
    public function create(User $user, Property $property): bool
    {
        return $user->getKey() !== $property->user_id;
    }

    /**
     * The admin list of every request (read only).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only the two parties see a request. Everyone else gets a 404 so the
     * existence of the record is not revealed.
     */
    public function view(User $user, VisitRequest $visit): Response
    {
        return $visit->partyOf($user) !== null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Moving a request to a new status. The transition table itself lives on
     * {@see VisitStatus::transitionsFor()}.
     */
    public function transition(User $user, VisitRequest $visit, VisitStatus $to): Response
    {
        $party = $visit->partyOf($user);

        if ($party === null) {
            return Response::denyAsNotFound();
        }

        return $visit->status->canTransition($party, $to)
            ? Response::allow()
            : Response::deny(__('visits.errors.invalid_transition'));
    }
}
