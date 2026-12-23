<?php

return [
    'attributes' => [
        'name_bn' => 'Bangla name',
        'name_en' => 'English name',
        'category' => 'category',
        'address' => 'address',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'reason' => 'reason',
        'file' => 'file',
    ],

    'errors' => [
        'outside_bangladesh' => 'The location must be inside Bangladesh.',
        'confirm_duplicate' => 'A similar place already exists. Tick the box to confirm this is a different place.',
        'invalid_transition' => 'This place is no longer in a state where that can be done. Reload the page.',
        'already_listed' => 'A place with this name is already listed or waiting for review nearby.',
        'too_many_pending' => 'You already have many suggestions waiting for review. Please wait for them to be reviewed.',
        'cannot_withdraw' => 'Only a suggestion that is still pending can be withdrawn.',
    ],

    'flash' => [
        'created' => 'Place added.',
        'updated' => 'Place updated.',
        'verified' => 'Place verified.',
        'rejected' => 'Place rejected.',
        'archived' => 'Place archived.',
        'restored' => 'Place restored.',
        'shown' => 'The place is now visible to the public.',
        'hidden' => 'The place is now hidden from the public.',
        'imported' => ':count places imported.',
        'suggested' => 'Thank you. Your suggestion was sent for review.',
        'withdrawn' => 'Suggestion withdrawn.',
    ],

    'import' => [
        'errors' => [
            'confirm_licensed' => 'Confirm that this data is licensed for use before marking it verified.',
            'unreadable' => 'The file could not be read.',
            'too_many_rows' => 'The file has more than :max rows. Split it into smaller files.',
            'empty' => 'The file has no rows.',
            'header' => 'The first row must name the columns. Required: category, latitude, longitude and name_bn or name_en. All columns: :columns.',
            'encoding' => 'The file must be saved as UTF-8.',
            'expired' => 'This preview has expired. Upload the file again.',
        ],
    ],

    'mail' => [
        'suggested' => [
            'subject' => 'A new place was suggested',
            'line' => 'A member suggested a missing place: ":place".',
            'action' => 'Review the place',
        ],
    ],
];
