<?php

namespace App\Services;

use App\Models\Favourite;
use App\Models\User;

/**
 * Which of a page's listings a user has saved: ONE query per page, however
 * many cards it shows, and none for guests.
 */
final class FavouriteLookup
{
    /**
     * @param  iterable<int>  $propertyIds
     * @return array<int, true> Saved property ids as keys.
     */
    public function among(?User $user, iterable $propertyIds): array
    {
        $ids = [];

        foreach ($propertyIds as $id) {
            $ids[] = (int) $id;
        }

        if ($user === null || $ids === []) {
            return [];
        }

        $saved = [];

        $found = Favourite::query()
            ->where('user_id', $user->getKey())
            ->whereIn('property_id', array_values(array_unique($ids)))
            ->pluck('property_id');

        foreach ($found as $id) {
            $saved[(int) $id] = true;
        }

        return $saved;
    }

    public function has(?User $user, int $propertyId): bool
    {
        return isset($this->among($user, [$propertyId])[$propertyId]);
    }
}
