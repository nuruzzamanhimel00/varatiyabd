<?php

return [

    'saved' => 'Search saved. We will tell you when new listings match.',
    'duplicate' => 'You already saved this search.',
    'updated' => 'Saved search updated.',
    'deleted' => 'Saved search deleted.',
    'notify_on' => 'Alerts are on for this search.',
    'notify_off' => 'Alerts are off for this search.',

    'validation' => [
        'limit' => 'You can save up to :max searches. Delete one to save another.',
        'empty' => 'Choose at least one filter before saving a search.',
        'name_required' => 'Please give the search a name.',
        'name_max' => 'The name may not be longer than :max characters.',
    ],

    'name' => [
        'default' => 'Saved search',
        'near' => 'Within :km km',
        'rent_between' => '৳:min–:max',
        'rent_from' => 'From ৳:min',
        'rent_to' => 'Up to ৳:max',
        'bedrooms' => ':count bed',
        'keyword' => '“:q”',
        'thousand_suffix' => 'k',
    ],

    'mail' => [
        'digest' => [
            'subject' => ':count new listings for “:name”',
            'line' => ':count new listings match your saved search “:name”:',
            'more' => 'and :count more',
            'action' => 'See the listings',
            'footer' => 'You can turn these alerts off in your saved searches.',
        ],
    ],

];
