<?php

namespace App\Services\Places;

use App\Enums\PlaceStatus;
use App\Models\Place;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Status changes of a place (SRS 7.10). Every method refuses a move the
 * current status does not allow, so a stale browser tab cannot corrupt a row.
 * Verifying a place that looks like a duplicate needs an explicit confirmation.
 */
final class PlaceWorkflow
{
    public function __construct(private readonly PlaceDuplicates $duplicates) {}

    /**
     * Duplicates of a place, for the approval screen.
     *
     * @return list<array{place: Place, distance_m: int, reason: 'nearby'|'same_area'}>
     */
    public function duplicatesOf(Place $place): array
    {
        return $this->duplicates->find($place->name_bn, $place->name_en, $place->latitude, $place->longitude, $place->area_id, $place->getKey());
    }

    /**
     * Publish a pending or rejected place.
     */
    public function verify(Place $place, User $admin, bool $confirmDuplicate = false): Place
    {
        $this->ensureStatus($place, [PlaceStatus::Pending, PlaceStatus::Rejected]);

        if (! $confirmDuplicate && $this->duplicatesOf($place) !== []) {
            throw ValidationException::withMessages(['confirm_duplicate' => __('places.errors.confirm_duplicate')]);
        }

        $place->forceFill([
            'status' => PlaceStatus::Verified,
            'verified_by' => $admin->getKey(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ])->save();

        return $place;
    }

    /**
     * Turn down a pending place, with a reason the submitter can read.
     */
    public function reject(Place $place, User $admin, string $reason): Place
    {
        $this->ensureStatus($place, [PlaceStatus::Pending]);

        $place->forceFill([
            'status' => PlaceStatus::Rejected,
            'rejection_reason' => $reason,
            'verified_by' => $admin->getKey(),
            'verified_at' => null,
        ])->save();

        return $place;
    }

    /**
     * Take a place out of use without deleting it.
     */
    public function archive(Place $place): Place
    {
        $this->ensureStatus($place, [PlaceStatus::Pending, PlaceStatus::Verified, PlaceStatus::Rejected]);

        $place->forceFill(['status' => PlaceStatus::Archived])->save();

        return $place;
    }

    /**
     * Bring an archived place back: verified again if it ever was, otherwise pending.
     */
    public function restore(Place $place): Place
    {
        $this->ensureStatus($place, [PlaceStatus::Archived]);

        $place->forceFill([
            'status' => $place->verified_at === null ? PlaceStatus::Pending : PlaceStatus::Verified,
        ])->save();

        return $place;
    }

    public function setVisibility(Place $place, bool $public): Place
    {
        $place->forceFill(['is_public' => $public])->save();

        return $place;
    }

    /**
     * @param  list<PlaceStatus>  $allowed
     */
    private function ensureStatus(Place $place, array $allowed): void
    {
        if (! in_array($place->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('places.errors.invalid_transition')]);
        }
    }
}
