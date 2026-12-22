<?php

namespace App\Policies;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;

/**
 * Listing authorization. Sellers act on their own listings only; admins
 * moderate any listing except their own. Every status rule lives here so
 * controllers, form requests and the UI abilities share one source of truth.
 */
class PropertyPolicy
{
    /**
     * Statuses in which the owner may change the listing details.
     *
     * @var list<PropertyStatus>
     */
    private const OWNER_EDITABLE = [
        PropertyStatus::Draft,
        PropertyStatus::Rejected,
        PropertyStatus::ChangesRequested,
        PropertyStatus::Approved,
        PropertyStatus::Rented,
        PropertyStatus::Unavailable,
    ];

    public function viewAny(User $user): bool
    {
        return $user->isSeller();
    }

    public function create(User $user): bool
    {
        return $user->isSeller();
    }

    public function view(User $user, Property $property): bool
    {
        return $this->owns($user, $property) || $user->isAdmin();
    }

    public function update(User $user, Property $property): bool
    {
        return $this->owns($user, $property) && in_array($property->status, self::OWNER_EDITABLE, true);
    }

    public function manageImages(User $user, Property $property): bool
    {
        return $this->update($user, $property);
    }

    public function submit(User $user, Property $property): bool
    {
        return $this->owns($user, $property)
            && in_array($property->status, [PropertyStatus::Draft, PropertyStatus::Rejected, PropertyStatus::ChangesRequested], true);
    }

    public function renew(User $user, Property $property): bool
    {
        return $this->owns($user, $property)
            && in_array($property->status, [PropertyStatus::Approved, PropertyStatus::Expired], true);
    }

    public function markRented(User $user, Property $property): bool
    {
        return $this->owns($user, $property) && $property->status === PropertyStatus::Approved;
    }

    public function markUnavailable(User $user, Property $property): bool
    {
        return $this->owns($user, $property) && $property->status === PropertyStatus::Approved;
    }

    public function reactivate(User $user, Property $property): bool
    {
        return $this->owns($user, $property)
            && in_array($property->status, [PropertyStatus::Rented, PropertyStatus::Unavailable], true);
    }

    /**
     * Owner "delete": archives the listing and hides it from the owner's list.
     */
    public function delete(User $user, Property $property): bool
    {
        return $this->owns($user, $property) && $property->status->canTransitionTo(PropertyStatus::Archived);
    }

    public function moderate(User $user): bool
    {
        return $user->isAdmin();
    }

    public function approve(User $user, Property $property): bool
    {
        return $this->canModerate($user, $property) && $property->status->canTransitionTo(PropertyStatus::Approved);
    }

    public function reject(User $user, Property $property): bool
    {
        return $this->canModerate($user, $property) && $property->status->canTransitionTo(PropertyStatus::Rejected);
    }

    public function requestChanges(User $user, Property $property): bool
    {
        return $this->canModerate($user, $property) && $property->status->canTransitionTo(PropertyStatus::ChangesRequested);
    }

    public function addNote(User $user, Property $property): bool
    {
        return $user->isAdmin();
    }

    public function adminArchive(User $user, Property $property): bool
    {
        return $user->isAdmin() && $property->status->canTransitionTo(PropertyStatus::Archived);
    }

    private function owns(User $user, Property $property): bool
    {
        return $property->user_id === $user->id;
    }

    /**
     * Admins moderate other people's listings: nobody reviews their own.
     */
    private function canModerate(User $user, Property $property): bool
    {
        return $user->isAdmin() && ! $this->owns($user, $property);
    }
}
