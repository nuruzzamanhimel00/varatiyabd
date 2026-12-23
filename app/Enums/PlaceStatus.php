<?php

namespace App\Enums;

/**
 * Verification state of a place. Only `Verified` places can be shown publicly.
 */
enum PlaceStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Archived = 'archived';
}
