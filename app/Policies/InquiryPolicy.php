<?php

namespace App\Policies;

use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InquiryPolicy
{
    /**
     * Anyone signed in may contact an owner, except about their own listing.
     */
    public function create(User $user, Property $property): bool
    {
        return $user->getKey() !== $property->user_id;
    }

    /**
     * Only the two parties see an inquiry. Everyone else gets a 404 so the
     * existence of the record is not revealed.
     */
    public function view(User $user, Inquiry $inquiry): Response
    {
        return $this->isParticipant($user, $inquiry)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * The owner works the inquiry through its statuses (never back to New, and
     * Viewed is only ever set from New); the sender may only close their own
     * open inquiry.
     */
    public function updateStatus(User $user, Inquiry $inquiry, InquiryStatus $to): Response
    {
        if ($user->getKey() === $inquiry->seller_id) {
            return match ($to) {
                InquiryStatus::New => Response::deny(),
                InquiryStatus::Viewed => $inquiry->status === InquiryStatus::New
                    ? Response::allow()
                    : Response::deny(),
                default => Response::allow(),
            };
        }

        if ($user->getKey() === $inquiry->buyer_id) {
            return $to === InquiryStatus::Closed && $inquiry->status->isOpen()
                ? Response::allow()
                : Response::deny();
        }

        return Response::denyAsNotFound();
    }

    private function isParticipant(User $user, Inquiry $inquiry): bool
    {
        return in_array($user->getKey(), [$inquiry->buyer_id, $inquiry->seller_id], true);
    }
}
