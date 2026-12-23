<?php

namespace App\Policies;

use App\Models\ReviewReport;
use App\Models\User;

class ReviewReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function handle(User $user, ReviewReport $report): bool
    {
        return $user->isAdmin();
    }
}
