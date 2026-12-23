<?php

namespace App\Policies;

use App\Models\SupportTicketAttachment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Attachments are downloadable by the ticket owner and by admins. Files that
 * belong to an internal note are admin-only, whoever owns the ticket.
 */
class SupportTicketAttachmentPolicy
{
    public function download(User $user, SupportTicketAttachment $attachment): Response
    {
        if ($user->isAdmin()) {
            return Response::allow();
        }

        $attachment->loadMissing(['ticket', 'message']);

        $ownsTicket = $attachment->ticket->user_id === $user->getKey();
        $internal = $attachment->message?->is_internal === true;

        return $ownsTicket && ! $internal
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
