<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;

/**
 * Who may moderate accounts. Admin only; never yourself; never the last
 * approved admin. Whether a given status change is a legal move is a
 * separate question answered by {@see self::canTransition()}.
 */
class UserPolicy
{
    /**
     * Legal moves per action: from-statuses and the resulting status.
     *
     * @var array<string, array{from: list<UserStatus>, to: UserStatus}>
     */
    public const TRANSITIONS = [
        'approve' => ['from' => [UserStatus::Pending, UserStatus::Rejected], 'to' => UserStatus::Approved],
        'reject' => ['from' => [UserStatus::Pending], 'to' => UserStatus::Rejected],
        'suspend' => ['from' => [UserStatus::Approved], 'to' => UserStatus::Suspended],
        'block' => ['from' => [UserStatus::Pending, UserStatus::Approved, UserStatus::Rejected, UserStatus::Suspended], 'to' => UserStatus::Blocked],
        'reactivate' => ['from' => [UserStatus::Suspended, UserStatus::Blocked], 'to' => UserStatus::Approved],
    ];

    public function viewAny(User $actor): bool
    {
        return $this->isModerator($actor);
    }

    public function view(User $actor, User $target): bool
    {
        return $this->isModerator($actor);
    }

    public function approve(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    public function reject(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    public function suspend(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    public function block(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    public function reactivate(User $actor, User $target): bool
    {
        return $this->canModerate($actor, $target);
    }

    /**
     * Grant the "Admin Verified" badge: approved accounts that are not yet verified.
     */
    public function verify(User $actor, User $target): bool
    {
        return $this->isModerator($actor)
            && ! $actor->is($target)
            && $target->isApproved()
            && ! $target->isAdminVerified();
    }

    /**
     * Take the "Admin Verified" badge away again.
     */
    public function unverify(User $actor, User $target): bool
    {
        return $this->isModerator($actor) && $target->isAdminVerified();
    }

    /**
     * Whether `$action` is a legal move from the target's current status.
     */
    public static function canTransition(string $action, User $target): bool
    {
        $rule = self::TRANSITIONS[$action] ?? null;

        return $rule !== null && in_array($target->status, $rule['from'], true);
    }

    private function isModerator(User $actor): bool
    {
        return $actor->isApproved() && $actor->isAdmin();
    }

    private function canModerate(User $actor, User $target): bool
    {
        if (! $this->isModerator($actor) || $actor->is($target)) {
            return false;
        }

        return ! ($target->isAdmin() && $this->isLastApprovedAdmin($target));
    }

    private function isLastApprovedAdmin(User $target): bool
    {
        return ! User::query()
            ->whereKeyNot($target->getKey())
            ->where('status', UserStatus::Approved->value)
            ->whereHas('roles', fn ($roles) => $roles->where('role', UserRole::Admin->value))
            ->exists();
    }
}
