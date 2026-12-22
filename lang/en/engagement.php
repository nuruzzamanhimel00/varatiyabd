<?php

return [

    'contact' => [
        'unavailable' => 'The owner has not shared this contact method. Please send a message instead.',
        'own_listing' => 'You cannot contact yourself about your own listing.',
        'rate_limited' => 'You have contacted too many owners recently. Please try again later.',
        'already_messaged' => 'You already sent a message about this listing today. Please wait for the owner to reply.',
        'busy' => 'Your previous request is still being processed. Please try again in a moment.',
        'sent' => 'Your message has been sent to the owner.',
    ],

    'inquiry' => [
        'status_updated' => 'Inquiry status updated.',
        'validation' => [
            'message_required' => 'Please write a short message for the owner.',
            'message_min' => 'Your message must be at least :min characters.',
            'message_max' => 'Your message may not be longer than :max characters.',
        ],
    ],

    'favourite' => [
        'unavailable' => 'This listing is no longer available.',
    ],

    'report' => [
        'submitted' => 'Thank you. Our team will review your report.',
        'duplicate' => 'You already have an open report for this listing.',
        'rate_limited' => 'You have sent too many reports today. Please try again tomorrow.',
        'own_listing' => 'You cannot report your own listing.',
        'resolved' => 'Report marked as resolved.',
        'dismissed' => 'Report dismissed.',
        'already_closed' => 'This report has already been closed.',
        'note_required' => 'Please describe the action taken.',
    ],

    'mail' => [
        'inquiry_received' => [
            'subject' => 'Someone is interested in your listing',
            'line' => ':sender contacted you about ":property". Open your inbox to see the details.',
            'action' => 'Open my inquiries',
        ],
        'report_resolved' => [
            'subject' => 'Your report has been reviewed',
            'line' => 'Thank you for reporting ":property". Our team reviewed it and took action.',
        ],
        'report_dismissed' => [
            'subject' => 'Your report has been reviewed',
            'line' => 'Thank you for reporting ":property". Our team reviewed it and found no violation.',
        ],
    ],

];
