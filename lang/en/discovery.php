<?php

return [
    'brand' => 'VaratiyaBD',

    'seo' => [
        'pageSuffix' => ' - Page :page',
        'home' => [
            'title' => 'Find flats, houses and shops for rent in Bangladesh',
            'description' => 'Search approved rental listings across Bangladesh: flats, houses, shops, offices and more. Compare rent, location and facilities in one place.',
        ],
        'list' => [
            'title' => 'Properties for rent',
            'description' => 'Browse approved flats, houses, shops and offices for rent. Filter by location, rent, bedrooms and more.',
        ],
        'map' => [
            'title' => 'Search rentals on the map',
            'description' => 'Find rental properties near you. Pick a radius and see approved listings on the map.',
        ],
    ],

    'landing' => [
        'relatedCategories' => 'Other property types',
        'relatedPlaces' => 'Nearby places',
        'category' => [
            'title' => ':category for rent',
            'intro' => 'Browse :count approved :category listings for rent. Filter by rent, location and facilities to find the right place.',
            'introEmpty' => 'There are no :category listings for rent right now. New listings appear here as soon as they are approved.',
        ],
        'location' => [
            'title' => 'Properties for rent in :place',
            'intro' => 'Browse :count approved rental listings in :place. Filter by rent, size and facilities to find the right place.',
            'introEmpty' => 'There are no rental listings in :place right now. New listings appear here as soon as they are approved.',
        ],
    ],

    'route' => [
        'outside' => 'Choose places inside Bangladesh.',
        'too_far' => 'That is too far for this way of travelling.',
        'unavailable' => 'The route server is not answering right now. Please try again shortly.',
    ],
];
