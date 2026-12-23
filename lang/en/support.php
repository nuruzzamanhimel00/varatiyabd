<?php

/*
|--------------------------------------------------------------------------
| Contact Us and support tickets (SRS 13, 14)
|--------------------------------------------------------------------------
| Server-side messages, validation texts and emails. The page text lives in
| resources/js/i18n/modules/support.{bn,en}.json. Keep Bangla in sync.
*/

return [

    'contact' => [
        'title' => 'Contact us',
        'description' => 'Send a message to the VaratiyaBD team about your account, a listing or anything else. We read every message.',
        'sent' => 'Thank you. Your message has been sent to our team.',
        'token_expired' => 'The form has expired. We refreshed it, please press Send again.',
        'too_fast' => 'That was very quick. Please check your message and send it again.',
        'rate_limited' => 'You have sent too many messages. Please try again later.',
    ],

    'ticket' => [
        'busy' => 'Your previous request is still being processed. Please try again in a moment.',
        'too_many_open' => 'You already have :max open tickets. Please wait for a reply or close one before opening another.',
        'rate_limited' => 'You have opened too many tickets today. Please try again tomorrow.',
        'closed' => 'This ticket is closed, so it cannot receive new replies.',
        'already_closed' => 'This ticket is already closed.',
        'property_missing' => 'We could not find that listing.',
    ],

    'flash' => [
        'created' => 'Ticket :number has been opened. We will reply here.',
        'replied' => 'Your reply has been sent.',
        'closed' => 'The ticket has been closed.',
        'note_added' => 'Internal note saved.',
        'assigned' => 'Ticket assigned.',
        'priority_changed' => 'Priority updated.',
        'status_changed' => 'Status updated.',
    ],

    'admin' => [
        'contact' => [
            'status_updated' => 'Message status updated.',
        ],
    ],

    'attributes' => [
        'name' => 'name',
        'email' => 'email address',
        'phone' => 'phone number',
        'subject' => 'subject',
        'message' => 'message',
        'attachment' => 'attachment',
        'attachments' => 'attachments',
        'attachments.*' => 'attachment',
        'category' => 'category',
        'description' => 'description',
        'body' => 'message',
        'property_id' => 'listing',
        'priority' => 'priority',
        'status' => 'status',
        'admin_id' => 'admin',
    ],

    'validation' => [
        'phone.regex' => 'Enter a valid Bangladesh mobile number, like 01712345678.',
        'attachment.mimes' => 'The attachment must be a JPG, PNG or PDF file.',
        'attachment.max' => 'The attachment must be 3 MB or smaller.',
        'attachment.uploaded' => 'The attachment could not be uploaded. Please try a smaller file.',
        'attachments.max' => 'You can attach up to 3 files.',
        'attachments.*.mimes' => 'Each attachment must be a JPG, PNG or PDF file.',
        'attachments.*.max' => 'Each attachment must be 3 MB or smaller.',
        'attachments.*.uploaded' => 'An attachment could not be uploaded. Please try a smaller file.',
    ],

    'mail' => [
        'ticket_created' => [
            'subject' => 'New support ticket :number',
            'line' => 'A member opened ticket :number: ":subject".',
            'action' => 'Open the ticket',
        ],
        'ticket_replied' => [
            'subject' => 'Reply on your ticket :number',
            'line' => 'Our team replied to your ticket :number: ":subject". Open it to read the reply.',
            'action' => 'Read the reply',
        ],
        'ticket_user_replied' => [
            'subject' => 'New reply on ticket :number',
            'line' => 'The member replied on ticket :number: ":subject".',
            'action' => 'Open the ticket',
        ],
        'ticket_resolved' => [
            'subject' => 'Your ticket :number was resolved',
            'line' => 'We marked your ticket :number ":subject" as resolved. If it is not solved, reply to reopen it.',
            'action' => 'Open the ticket',
        ],
        'ticket_closed' => [
            'subject' => 'Your ticket :number was closed',
            'line' => 'Your ticket :number ":subject" has been closed.',
            'action' => 'Open the ticket',
        ],
        'contact_received' => [
            'subject' => 'New message from the Contact Us form',
            'line' => 'Someone sent a message: ":subject".',
            'action' => 'Open the message',
        ],
    ],

];
