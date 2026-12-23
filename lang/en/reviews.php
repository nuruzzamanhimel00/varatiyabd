<?php

return [

    'eligibility' => [
        'self' => 'You cannot review yourself.',
        'inactive' => 'Your account cannot post reviews right now.',
        'unavailable' => 'This seller cannot be reviewed.',
        'no_interaction' => 'You can review a seller after you contact them or a visit with them is accepted.',
        'expired' => 'Your last contact with this seller is too old to review. Reviews are open for a limited time after contact.',
        'not_enough' => 'You need more contact with this seller before you can review them.',
        'already_reviewed' => 'You have already reviewed this seller for your latest contact.',
    ],

    'validation' => [
        'body_min' => 'Please write at least :min characters.',
    ],

    'flash' => [
        'submitted' => 'Thank you. Your review will appear after our team checks it.',
        'published' => 'Thank you. Your review is now live.',
        'reported' => 'Thank you. Our team will look at this review.',
        'replied' => 'Your reply has been posted.',
    ],

    'report' => [
        'duplicate' => 'You have already reported this review.',
    ],

    'moderation' => [
        'invalid_transition' => 'This review cannot be changed this way.',
        'report_closed' => 'This report has already been handled.',
        'reason_required' => 'Please give a reason. The reviewer will see it.',
        'approved' => 'Review approved.',
        'rejected' => 'Review rejected.',
        'hidden' => 'Review hidden.',
        'restored' => 'Review restored.',
        'report_dismissed' => 'Report dismissed.',
        'report_hidden' => 'Review hidden and report closed.',
        'report_warned' => 'Reviewer warned and report closed.',
    ],

    'mail' => [
        'reason' => 'Reason: :reason',
        'action' => 'Open',
        'received' => [
            'subject' => 'You have a new review',
            'line' => ':person left a review about you on VaratiyaBD.',
        ],
        'approved' => [
            'subject' => 'Your review is live',
            'line' => 'Your review of :person is now visible on their profile.',
        ],
        'rejected' => [
            'subject' => 'Your review was not published',
            'line' => 'We could not publish your review of :person.',
        ],
        'warned' => [
            'subject' => 'A warning about your review',
            'line' => 'Your review of :person was reported and does not follow our guidelines. Please keep reviews honest, polite and about your own experience.',
        ],
    ],

];
