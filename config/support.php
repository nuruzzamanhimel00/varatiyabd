<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Contact Us (SRS 13.1)
    |--------------------------------------------------------------------------
    | `notify_by_mail` sends admins one email per message in addition to the
    | in-app notification. Off by default so a spammer cannot flood inboxes.
    */
    'contact' => [
        'notify_by_mail' => (bool) env('SUPPORT_CONTACT_MAIL', false),
        'per_email_per_hour' => 5,
        'per_ip_per_hour' => 15,
        'min_fill_seconds' => 3,
        'form_token_ttl_minutes' => 240,
        'message_max' => 3000,
        'subject_max' => 150,
    ],

    /*
    |--------------------------------------------------------------------------
    | Support tickets (SRS 13.2 - 13.4)
    |--------------------------------------------------------------------------
    */
    'tickets' => [
        'max_open_per_user' => 5,
        'per_day' => 10,
        'subject_max' => 150,
        'description_max' => 5000,
        'message_max' => 5000,
        'per_page' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Attachments (private `local` disk, never web-accessible)
    |--------------------------------------------------------------------------
    */
    'attachments' => [
        'disk' => 'local',
        'max_kb' => 3072,
        'max_per_message' => 3,
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
    ],

];
