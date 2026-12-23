<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Services\Support\AttachmentStorage;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authorised download of a ticket attachment (owner or admin; internal-note
 * files are admin-only). Used by both the member and the admin routes.
 */
class TicketAttachmentController extends Controller
{
    public function download(SupportTicket $ticket, SupportTicketAttachment $attachment, AttachmentStorage $storage): StreamedResponse
    {
        abort_unless($attachment->ticket_id === $ticket->getKey(), 404);

        Gate::authorize('download', $attachment);

        return $storage->download($attachment->disk, $attachment->path, $attachment->original_name, $attachment->mime);
    }
}
