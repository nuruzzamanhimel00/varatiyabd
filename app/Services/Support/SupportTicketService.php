<?php

namespace App\Services\Support;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\SupportTicketCreated;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use App\Notifications\SupportTicketUserReplied;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Every state change of a support ticket (SRS 13.2 - 13.4): opening, replying,
 * internal notes, assignment, priority and status. Status rules come from
 * {@see TicketStatus}; this class applies them, writes the audit trail and
 * sends the notifications.
 */
class SupportTicketService
{
    private const NUMBER_ATTEMPTS = 5;

    private const DAY_IN_SECONDS = 86400;

    public function __construct(private readonly AttachmentStorage $attachments) {}

    /**
     * Open a ticket for a member. Enforces the open-ticket cap and the daily limit.
     *
     * @param  list<UploadedFile>  $files
     */
    public function open(
        User $user,
        TicketCategory $category,
        string $subject,
        string $description,
        ?int $propertyId = null,
        array $files = [],
    ): SupportTicket {
        $lock = Cache::lock("support-tickets:user:{$user->getKey()}", 10);

        if (! $lock->get()) {
            throw ValidationException::withMessages(['form' => __('support.ticket.busy')]);
        }

        try {
            $this->guardLimits($user);

            $ticket = $this->createNumbered($user, $category, $subject, $description, $propertyId, $files);

            RateLimiter::hit($this->dailyKey($user), self::DAY_IN_SECONDS);
        } finally {
            $lock->release();
        }

        ActivityLogger::log($user, 'support_ticket.created', $ticket, [
            'number' => $ticket->number,
            'category' => $category->value,
        ]);

        Notification::send(
            self::activeAdmins(),
            new SupportTicketCreated($ticket->getKey(), $ticket->number, $ticket->subject),
        );

        return $ticket;
    }

    /**
     * A reply from the ticket owner: reopens a resolved ticket, hands a
     * waiting ticket back to the team and tells the assigned admin.
     *
     * @param  list<UploadedFile>  $files
     */
    public function userReply(SupportTicket $ticket, User $author, string $body, array $files = []): SupportTicketMessage
    {
        $message = DB::transaction(function () use ($ticket, $author, $body, $files): SupportTicketMessage {
            $this->lock($ticket);

            $message = $this->addMessage($ticket, $author, $body, false, $files);
            $this->applyStatus($ticket, $ticket->status->afterUserReply($ticket->assigned_admin_id !== null), $author);
            $ticket->forceFill(['last_reply_at' => now()])->save();

            return $message;
        });

        ActivityLogger::log($author, 'support_ticket.replied', $ticket, ['number' => $ticket->number]);

        $assignee = $ticket->assigned_admin_id === null ? null : User::query()->find($ticket->assigned_admin_id);
        $assignee?->notify(new SupportTicketUserReplied($ticket->getKey(), $ticket->number, $ticket->subject));

        return $message;
    }

    /**
     * A public reply from an admin. The ticket waits for the user unless the
     * admin picks another status; an unassigned ticket is assigned to the replier.
     *
     * @param  list<UploadedFile>  $files
     */
    public function adminReply(
        SupportTicket $ticket,
        User $admin,
        string $body,
        ?TicketStatus $status = null,
        array $files = [],
    ): SupportTicketMessage {
        $message = DB::transaction(function () use ($ticket, $admin, $body, $status, $files): SupportTicketMessage {
            $this->lock($ticket);

            $message = $this->addMessage($ticket, $admin, $body, false, $files);
            $this->applyStatus($ticket, TicketStatus::afterAdminReply($status), $admin);
            $ticket->forceFill([
                'last_reply_at' => now(),
                'assigned_admin_id' => $ticket->assigned_admin_id ?? $admin->getKey(),
            ])->save();

            return $message;
        });

        ActivityLogger::log($admin, 'support_ticket.admin_replied', $ticket, ['number' => $ticket->number]);

        $this->notifyOwner($ticket, $admin, new SupportTicketReplied($ticket->getKey(), $ticket->number, $ticket->subject));

        return $message;
    }

    /**
     * An admin-only note. Changes no status and notifies nobody.
     */
    public function addInternalNote(SupportTicket $ticket, User $admin, string $body): SupportTicketMessage
    {
        $message = $this->addMessage($ticket, $admin, $body, true, []);

        ActivityLogger::log($admin, 'support_ticket.note_added', $ticket, ['number' => $ticket->number]);

        return $message;
    }

    /**
     * An explicit status change by an admin (resolve, close, reopen, ...).
     * The owner is told when the ticket is resolved or closed.
     */
    public function changeStatus(SupportTicket $ticket, User $admin, TicketStatus $status): bool
    {
        $changed = DB::transaction(function () use ($ticket, $admin, $status): bool {
            $this->lock($ticket);

            return $this->applyStatus($ticket, $status, $admin);
        });

        if ($changed && $status->notifiesOwner()) {
            $this->notifyOwner($ticket, $admin, new SupportTicketStatusChanged(
                $ticket->getKey(),
                $ticket->number,
                $ticket->subject,
                $status->value,
            ));
        }

        return $changed;
    }

    /**
     * The ticket owner closes their own ticket.
     */
    public function close(SupportTicket $ticket, User $owner): bool
    {
        return DB::transaction(function () use ($ticket, $owner): bool {
            $this->lock($ticket);

            return $this->applyStatus($ticket, TicketStatus::Closed, $owner);
        });
    }

    public function assign(SupportTicket $ticket, User $admin, User $assignee): void
    {
        $previous = $ticket->assigned_admin_id;

        $ticket->forceFill(['assigned_admin_id' => $assignee->getKey()])->save();

        ActivityLogger::log($admin, 'support_ticket.assigned', $ticket, [
            'number' => $ticket->number,
            'from' => $previous,
            'to' => $assignee->getKey(),
        ]);
    }

    public function setPriority(SupportTicket $ticket, User $admin, TicketPriority $priority): void
    {
        $previous = $ticket->priority;

        $ticket->forceFill(['priority' => $priority])->save();

        ActivityLogger::log($admin, 'support_ticket.priority_changed', $ticket, [
            'number' => $ticket->number,
            'from' => $previous->value,
            'to' => $priority->value,
        ]);
    }

    /**
     * Approved accounts holding the admin role.
     *
     * @return Collection<int, User>
     */
    public static function activeAdmins(): Collection
    {
        return User::query()
            ->where('status', UserStatus::Approved->value)
            ->whereHas('roles', fn ($query) => $query->where('role', UserRole::Admin->value))
            ->get();
    }

    /**
     * Next sequence number of a year. The unique (year, sequence) index is what
     * makes concurrent requests safe: the loser of a race retries and re-reads.
     */
    protected function nextSequence(int $year): int
    {
        return (int) SupportTicket::query()->where('year', $year)->max('sequence') + 1;
    }

    public static function formatNumber(int $year, int $sequence): string
    {
        return sprintf('TKT-%d-%05d', $year, $sequence);
    }

    private function dailyKey(User $user): string
    {
        return "support-tickets:day:{$user->getKey()}";
    }

    private function guardLimits(User $user): void
    {
        $open = SupportTicket::query()->where('user_id', $user->getKey())->active()->count();

        if ($open >= (int) config('support.tickets.max_open_per_user')) {
            throw ValidationException::withMessages([
                'form' => __('support.ticket.too_many_open', ['max' => (int) config('support.tickets.max_open_per_user')]),
            ]);
        }

        if (RateLimiter::tooManyAttempts($this->dailyKey($user), (int) config('support.tickets.per_day'))) {
            throw ValidationException::withMessages(['form' => __('support.ticket.rate_limited')]);
        }
    }

    /**
     * Create the ticket with a fresh number. Each attempt is its own
     * transaction so a retry after a unique-index collision sees the row that
     * won the race.
     *
     * @param  list<UploadedFile>  $files
     */
    private function createNumbered(
        User $user,
        TicketCategory $category,
        string $subject,
        string $description,
        ?int $propertyId,
        array $files,
    ): SupportTicket {
        for ($attempt = 1; ; $attempt++) {
            $stored = [];

            try {
                return DB::transaction(function () use ($user, $category, $subject, $description, $propertyId, $files, &$stored): SupportTicket {
                    $year = (int) now()->format('Y');
                    $sequence = $this->nextSequence($year);

                    $ticket = SupportTicket::query()->create([
                        'number' => self::formatNumber($year, $sequence),
                        'year' => $year,
                        'sequence' => $sequence,
                        'user_id' => $user->getKey(),
                        'category' => $category,
                        'subject' => $subject,
                        'description' => $description,
                        'priority' => TicketPriority::Normal,
                        'status' => TicketStatus::Open,
                        'property_id' => $propertyId,
                        'last_reply_at' => now(),
                    ]);

                    $this->storeAttachments($ticket, null, $files, $stored);

                    return $ticket;
                });
            } catch (Throwable $exception) {
                foreach ($stored as $file) {
                    $this->attachments->delete($file['disk'], $file['path']);
                }

                if (! $exception instanceof UniqueConstraintViolationException || $attempt >= self::NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Re-read the ticket under a row lock so two simultaneous replies cannot
     * both act on a stale status.
     */
    private function lock(SupportTicket $ticket): void
    {
        SupportTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

        $ticket->refresh();
    }

    /**
     * Move the ticket to a status and keep `closed_at` in step. Returns whether it changed.
     */
    private function applyStatus(SupportTicket $ticket, TicketStatus $status, User $actor): bool
    {
        $previous = $ticket->status;

        if ($previous === $status) {
            return false;
        }

        $ticket->forceFill([
            'status' => $status,
            'closed_at' => $status === TicketStatus::Closed ? now() : null,
        ])->save();

        ActivityLogger::log($actor, 'support_ticket.status_changed', $ticket, [
            'number' => $ticket->number,
            'from' => $previous->value,
            'to' => $status->value,
        ]);

        return true;
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    private function addMessage(SupportTicket $ticket, User $author, string $body, bool $internal, array $files): SupportTicketMessage
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($ticket, $author, $body, $internal, $files, &$stored): SupportTicketMessage {
                if (! $internal && ! $ticket->status->acceptsReplies()) {
                    throw ValidationException::withMessages(['body' => __('support.ticket.closed')]);
                }

                $message = SupportTicketMessage::query()->create([
                    'ticket_id' => $ticket->getKey(),
                    'user_id' => $author->getKey(),
                    'body' => $body,
                    'is_internal' => $internal,
                ]);

                $this->storeAttachments($ticket, $message, $internal ? [] : $files, $stored);

                return $message;
            });
        } catch (Throwable $exception) {
            foreach ($stored as $file) {
                $this->attachments->delete($file['disk'], $file['path']);
            }

            throw $exception;
        }
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  list<array{disk: string, path: string}>  $stored  filled by reference so a failure can clean up
     */
    private function storeAttachments(SupportTicket $ticket, ?SupportTicketMessage $message, array $files, array &$stored): void
    {
        foreach ($files as $file) {
            $info = $this->attachments->store($file, "support/tickets/{$ticket->getKey()}");
            $stored[] = ['disk' => $info['disk'], 'path' => $info['path']];

            $ticket->attachments()->create([
                'message_id' => $message?->getKey(),
                'disk' => $info['disk'],
                'path' => $info['path'],
                'original_name' => $info['name'],
                'mime' => $info['mime'],
                'size' => $info['size'],
            ]);
        }
    }

    private function notifyOwner(SupportTicket $ticket, User $actor, SupportTicketReplied|SupportTicketStatusChanged $notification): void
    {
        $owner = $ticket->user;

        if ($owner->isNot($actor)) {
            $owner->notify($notification);
        }
    }
}
