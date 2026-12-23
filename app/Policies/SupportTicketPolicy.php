<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * A ticket is visible to its owner and to admins only. Everyone else gets a
 * 404 so the existence of a ticket is not revealed.
 */
class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApproved();
    }

    public function create(User $user): bool
    {
        return $user->isApproved();
    }

    public function view(User $user, SupportTicket $ticket): Response
    {
        return $user->isAdmin() || $this->owns($user, $ticket)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Public replies by the owner or an admin, until the ticket is closed.
     */
    public function reply(User $user, SupportTicket $ticket): Response
    {
        $viewing = $this->view($user, $ticket);

        if ($viewing->denied()) {
            return $viewing;
        }

        return $ticket->status->acceptsReplies()
            ? Response::allow()
            : Response::deny(__('support.ticket.closed'));
    }

    /**
     * Only the owner closes a ticket from the member side.
     */
    public function close(User $user, SupportTicket $ticket): Response
    {
        if (! $this->owns($user, $ticket)) {
            return Response::denyAsNotFound();
        }

        return $ticket->status->acceptsReplies()
            ? Response::allow()
            : Response::deny(__('support.ticket.already_closed'));
    }

    /**
     * Admin-side work: internal notes, assignment, priority, status.
     */
    public function manage(User $user, SupportTicket $ticket): bool
    {
        return $user->isAdmin();
    }

    private function owns(User $user, SupportTicket $ticket): bool
    {
        return $user->getKey() === $ticket->user_id;
    }
}
