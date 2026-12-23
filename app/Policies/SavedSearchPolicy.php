<?php

namespace App\Policies;

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SavedSearchPolicy
{
    /**
     * Any approved account may keep saved searches.
     */
    public function create(User $user): bool
    {
        return $user->status->canAccess();
    }

    /**
     * Only the owner can change or delete a saved search. Everyone else gets a
     * 404 so the existence of someone else's record is never revealed.
     */
    public function update(User $user, SavedSearch $savedSearch): Response
    {
        return $this->owns($user, $savedSearch) ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, SavedSearch $savedSearch): Response
    {
        return $this->update($user, $savedSearch);
    }

    private function owns(User $user, SavedSearch $savedSearch): bool
    {
        return $user->getKey() === $savedSearch->user_id;
    }
}
