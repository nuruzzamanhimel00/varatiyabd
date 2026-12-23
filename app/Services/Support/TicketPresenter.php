<?php

namespace App\Services\Support;

use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Support\Locale;
use App\Support\PropertyUrl;

/**
 * Shapes tickets for the Inertia pages. The member view never contains
 * internal notes, their attachments or an admin's personal name; the admin
 * view contains everything.
 */
final class TicketPresenter
{
    /**
     * One row of a ticket list.
     *
     * @return array<string, mixed>
     */
    public function summary(SupportTicket $ticket, bool $forAdmin = false): array
    {
        $row = [
            'id' => $ticket->getKey(),
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'category' => $ticket->category->value,
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
            'created_at' => $ticket->created_at?->toIso8601String(),
            'last_reply_at' => $ticket->last_reply_at?->toIso8601String(),
        ];

        if ($forAdmin) {
            $row['user_name'] = $ticket->user->name;
            $row['assignee_name'] = $ticket->assignee?->name;
        }

        return $row;
    }

    /**
     * The ticket header shown above the thread.
     *
     * @return array<string, mixed>
     */
    public function detail(SupportTicket $ticket, bool $forAdmin): array
    {
        $detail = [
            ...$this->summary($ticket),
            'description' => $ticket->description,
            'closed_at' => $ticket->closed_at?->toIso8601String(),
            'can_reply' => $ticket->status->acceptsReplies(),
            'property' => $this->property($ticket, $forAdmin),
            'attachments' => $this->attachments(
                $ticket->attachments->filter(fn (SupportTicketAttachment $file): bool => $file->message_id === null),
                $ticket,
                $forAdmin,
            ),
        ];

        if ($forAdmin) {
            $detail['owner'] = [
                'id' => $ticket->user->getKey(),
                'name' => $ticket->user->name,
                'email' => $ticket->user->email,
                'phone' => $ticket->user->phone,
            ];
            $detail['assigned_admin_id'] = $ticket->assigned_admin_id;
            $detail['assignee_name'] = $ticket->assignee?->name;
        }

        return $detail;
    }

    /**
     * The thread, oldest first. Internal notes are only loaded for admins.
     *
     * @return list<array<string, mixed>>
     */
    public function thread(SupportTicket $ticket, bool $forAdmin): array
    {
        $messages = $ticket->messages()
            ->when(! $forAdmin, fn ($query) => $query->where('is_internal', false))
            ->with(['author:id,name', 'attachments'])
            ->orderBy('id')
            ->get();

        return array_values($messages
            ->map(fn (SupportTicketMessage $message): array => $this->message($message, $ticket, $forAdmin))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function message(SupportTicketMessage $message, SupportTicket $ticket, bool $forAdmin): array
    {
        $fromOwner = $message->user_id === $ticket->user_id;

        $row = [
            'id' => $message->getKey(),
            'body' => $message->body,
            'from' => $fromOwner ? 'user' : 'staff',
            'created_at' => $message->created_at?->toIso8601String(),
            'attachments' => $this->attachments($message->attachments, $ticket, $forAdmin),
        ];

        if ($forAdmin) {
            $row['is_internal'] = $message->is_internal;
            $row['author_name'] = $message->author->name;
        }

        return $row;
    }

    /**
     * @param  iterable<SupportTicketAttachment>  $files
     * @return list<array{id: int, name: string, mime: string, size: int, url: string}>
     */
    private function attachments(iterable $files, SupportTicket $ticket, bool $forAdmin): array
    {
        $routeName = $forAdmin ? 'admin.support.attachments.download' : 'support.attachments.download';
        $rows = [];

        foreach ($files as $file) {
            $rows[] = [
                'id' => $file->getKey(),
                'name' => $file->original_name,
                'mime' => $file->mime,
                'size' => $file->size,
                'url' => Locale::route($routeName, ['ticket' => $ticket->getKey(), 'attachment' => $file->getKey()], false),
            ];
        }

        return $rows;
    }

    /**
     * The referenced listing. A member sees it only while it is public (or
     * theirs); an admin always sees it.
     *
     * @return array{id: int, title: string, url: string|null}|null
     */
    private function property(SupportTicket $ticket, bool $forAdmin): ?array
    {
        if ($ticket->property_id === null) {
            return null;
        }

        $property = $ticket->property;

        if ($property === null) {
            return null;
        }

        $public = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();

        if (! $forAdmin && ! $public && ! $this->ownedBy($property, $ticket->user)) {
            return null;
        }

        return [
            'id' => $property->getKey(),
            'title' => $property->title,
            'url' => $public ? PropertyUrl::url($property, false) : null,
        ];
    }

    private function ownedBy(Property $property, User $user): bool
    {
        return $property->user_id === $user->getKey();
    }
}
