<?php

namespace App\Enums;

/**
 * Support ticket lifecycle (SRS 13.3). Every rule about which status follows
 * which action lives here, so the controllers, the service and the tests share
 * one source of truth.
 */
enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingForUser = 'waiting_for_user';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::WaitingForUser => 'Waiting for you',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /**
     * Statuses that still count towards a user's open-ticket cap.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Open, self::InProgress, self::WaitingForUser];
    }

    /**
     * Whether the ticket still counts as open work.
     */
    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /**
     * Whether anyone may still add a public reply.
     */
    public function acceptsReplies(): bool
    {
        return $this !== self::Closed;
    }

    /**
     * Status after the ticket owner replies: a resolved ticket is reopened,
     * a ticket waiting for the user goes back to the team (in progress when
     * someone is assigned, open otherwise), anything else is unchanged.
     */
    public function afterUserReply(bool $hasAssignee): self
    {
        return match ($this) {
            self::Resolved => self::Open,
            self::WaitingForUser => $hasAssignee ? self::InProgress : self::Open,
            default => $this,
        };
    }

    /**
     * Statuses an admin may pick together with a reply.
     *
     * @return list<self>
     */
    public static function adminReplyChoices(): array
    {
        return [self::InProgress, self::WaitingForUser, self::Resolved, self::Closed];
    }

    /**
     * Status after an admin reply: waiting for the user unless the admin
     * chose another allowed status.
     */
    public static function afterAdminReply(?self $chosen): self
    {
        return $chosen !== null && in_array($chosen, self::adminReplyChoices(), true)
            ? $chosen
            : self::WaitingForUser;
    }

    /**
     * Whether the owner is told about a move to this status.
     */
    public function notifiesOwner(): bool
    {
        return in_array($this, [self::Resolved, self::Closed], true);
    }
}
