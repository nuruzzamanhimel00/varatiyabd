<?php

/*
|--------------------------------------------------------------------------
| Email templates, preferences and log (SRS 14)
|--------------------------------------------------------------------------
| Server messages. Page copy lives in resources/js/i18n/modules/email.{bn,en}.json.
*/

return [

    'template' => [
        'saved' => 'Email template saved.',
        'reset' => 'The email now uses the default wording again.',
    ],

    'preferences' => [
        'saved' => 'Your email preferences have been saved.',
    ],

    'validation' => [
        'no_html' => 'Use plain text only. HTML tags are not allowed.',
        'unknown_placeholder' => 'These placeholders are not available for this email: :placeholders.',
    ],

    'attributes' => [
        'subject_bn' => 'subject (Bangla)',
        'subject_en' => 'subject (English)',
        'body_bn' => 'message (Bangla)',
        'body_en' => 'message (English)',
    ],

];
