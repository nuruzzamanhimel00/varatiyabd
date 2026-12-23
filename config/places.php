<?php

/*
|--------------------------------------------------------------------------
| Place database (SRS 7.7 - 7.10)
|--------------------------------------------------------------------------
*/
return [
    /** Two places with the same normalised name closer than this are flagged as duplicates. */
    'duplicate_radius_m' => 300,

    'autocomplete' => [
        'min_chars' => 2,
        'max_chars' => 60,
        'limit' => 8,
        'throttle' => '60,1,places-autocomplete',
    ],

    'suggest' => [
        /** Named bucket: five suggestions per user per hour. */
        'throttle' => '5,60,place-suggest',
        /** Most suggestions a user may have waiting for review. */
        'max_pending' => 10,
        'note_max' => 500,
    ],

    'import' => [
        'max_rows' => 500,
        'max_kb' => 512,
        'throttle' => '10,10,place-import',
        /** Minutes an uploaded preview stays valid before it must be uploaded again. */
        'preview_ttl_minutes' => 30,
    ],
];
