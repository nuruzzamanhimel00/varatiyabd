<?php

return [

    'flash' => [
        'requested' => 'Your visit request has been sent to the owner.',
        'accepted' => 'Visit accepted. The buyer can now see your phone number.',
        'rejected' => 'Visit declined.',
        'rescheduled' => 'Another time has been suggested to the buyer.',
        'completed' => 'Visit marked as completed.',
        'cancelled' => 'Visit request cancelled.',
        'reschedule_accepted' => 'You accepted the new time. The visit is confirmed.',
    ],

    'errors' => [
        'duplicate' => 'You already have an open visit request for this listing. Cancel it or wait for the owner to answer.',
        'rate_limited' => 'You have sent too many visit requests recently. Please try again later.',
        'busy' => 'Your previous request is still being processed. Please try again in a moment.',
        'invalid_transition' => 'This visit request can no longer be changed this way.',
        'too_early' => 'A visit can only be marked as completed on or after the visit date.',
    ],

    'validation' => [
        'time_past' => 'Please choose a time that has not passed yet, between 8:00 AM and 9:00 PM.',
        'phone_invalid' => 'Please enter a valid mobile number, for example 01712345678.',
    ],

    'mail' => [
        'when' => 'Date and time: :date, :time',
        'disclaimer' => 'Visit requests only help you agree on a time. VaratiyaBD does not book, take payments or sign agreements.',
        'action' => 'Open my visit requests',
        'requested' => [
            'subject' => 'Someone wants to visit your property',
            'line' => ':actor asked to visit ":property".',
        ],
        'cancelled' => [
            'subject' => 'A visit request was cancelled',
            'line' => ':actor cancelled the visit request for ":property".',
        ],
        'reschedule_accepted' => [
            'subject' => 'The new visit time was accepted',
            'line' => ':actor accepted the time you suggested for ":property". The visit is confirmed.',
        ],
        'accepted' => [
            'subject' => 'Your visit request was accepted',
            'line' => ':actor accepted your visit request for ":property". You can now see their phone number.',
        ],
        'rejected' => [
            'subject' => 'Your visit request was declined',
            'line' => ':actor could not accept your visit request for ":property".',
        ],
        'rescheduled' => [
            'subject' => 'The owner suggested another time',
            'line' => ':actor suggested another time to visit ":property". Open your visit requests to accept it or cancel.',
        ],
        'completed' => [
            'subject' => 'Your visit was marked as completed',
            'line' => ':actor marked your visit to ":property" as completed.',
        ],
    ],

];
