<?php

/*
| Built-in text of the home page. Admins change it from /admin/homepage; what they leave
| blank comes from here. Items must stay in the same order in both languages.
*/

return [

    'sections' => [
        'hero' => [
            'title' => 'Find a home or property you like, the easy way',
            'subtitle' => 'Houses, flats, rooms, shops, offices or warehouses: tell us the area and your budget, and see what is available.',
            'sign' => 'To let',
        ],
        'categories' => [
            'title' => 'What kind of place do you need?',
            'subtitle' => 'From somewhere to live to somewhere to work, pick a type and go straight to the listings.',
        ],
        'featured' => [
            'title' => 'Selected properties',
            'subtitle' => 'Listings with photos, verified owners first.',
        ],
        'story' => [
            'title' => 'Our story: a rental notice in the rain',
            'subtitle' => 'Three people on one lane need a home, one needs a shop, and an uncle\'s flat has been empty for two months. Once the rain washes the number away, how will they find each other?',
            'button' => 'Watch the story',
        ],
        'stats' => [
            'title' => 'How big is our neighbourhood now?',
            'subtitle' => 'Everyone who rents out and everyone who is looking, together on VaratiyaBD.',
        ],
        'map' => [
            'title' => 'Choose your home on the map',
            'subtitle' => 'See how close it is to your office, school or bus stop. Share your location to see nearby properties with their distance.',
            'button' => 'Explore properties on the map',
        ],
        'budget' => [
            'title' => 'What can you get on your budget?',
            'subtitle' => 'Set a monthly rent and the lights come on in the buildings that have room for you.',
            'button' => 'See the listings',
        ],
        'latest' => [
            'title' => 'Latest listings',
            'subtitle' => 'Be the first to see them, and the first to call.',
        ],
        'areas' => [
            'title' => 'Browse by area',
            'subtitle' => 'The areas with the most listings right now.',
        ],
        'how' => [
            'title' => 'How VaratiyaBD works',
            'subtitle' => 'Looking for a place or renting one out, both take a few steps.',
            'items' => [
                ['group' => 'seeker', 'title' => 'Search for a property', 'body' => 'Set the area, the type and your rent limit.'],
                ['group' => 'seeker', 'title' => 'See where it is on the map', 'body' => 'Check what is nearby and how far away it is.'],
                ['group' => 'seeker', 'title' => 'Read the details', 'body' => 'Photos, rent, advance and other costs in one place.'],
                ['group' => 'seeker', 'title' => 'Contact the owner', 'body' => 'Log in to call or send a message.'],
                ['group' => 'owner', 'title' => 'Create an account', 'body' => 'It opens once an admin approves it.'],
                ['group' => 'owner', 'title' => 'Post your property', 'body' => 'Add photos, the rent and its place on the map.'],
                ['group' => 'owner', 'title' => 'Receive inquiries', 'body' => 'Your listing appears in search after approval.'],
                ['group' => 'owner', 'title' => 'Talk to renters', 'body' => 'Arrange a visit and settle the terms between you.'],
            ],
        ],
        'approval' => [
            'title' => 'How a listing reaches you',
            'subtitle' => 'No listing goes live by itself. We look at it first.',
            'sign' => 'Approved',
            'items' => [
                ['title' => 'The owner sends it in', 'body' => 'With photos, the rent, the address and its place on the map.'],
                ['title' => 'An admin checks it', 'body' => 'If something does not add up, the owner is asked to correct it.'],
                ['title' => 'It gets the approval stamp', 'body' => 'Only when everything is in order.'],
                ['title' => 'It appears in search and on the map', 'body' => 'Now you can see it and contact the owner.'],
            ],
        ],
        'why' => [
            'title' => 'Why VaratiyaBD',
            'subtitle' => 'Our job is to take the trouble out of finding a place.',
            'items' => [
                ['icon' => 'map', 'title' => 'Search by location', 'body' => 'From division down to neighbourhood, or by distance on the map.'],
                ['icon' => 'phone', 'title' => 'Talk to the owner directly', 'body' => 'No commission to anyone in between.'],
                ['icon' => 'shield', 'title' => 'Approved listings', 'body' => 'An admin looks at every listing before it is published.'],
                ['icon' => 'building', 'title' => 'Every kind of property', 'body' => 'Messes, sublets, flats, shops, offices and warehouses together.'],
            ],
        ],
        'visit' => [
            'title' => 'What to check when you view a home',
            'subtitle' => 'Tap the things in the room and check them one by one.',
            'sign' => 'All checked',
            'button' => 'All safety advice',
            'items' => [
                ['icon' => 'lock', 'title' => 'Door and locks', 'body' => 'Lock and unlock every bolt yourself. Ask when the main gate closes at night.'],
                ['icon' => 'power', 'title' => 'Electricity and meter', 'body' => 'Try the lights, fans and sockets. Ask whether the flat has its own meter.'],
                ['icon' => 'window', 'title' => 'Light and air', 'body' => 'Open the windows. Go in the daytime if you can.'],
                ['icon' => 'wall', 'title' => 'Damp on the walls', 'body' => 'Look at the ceiling and the corners. Fresh paint can hide a stain.'],
                ['icon' => 'water', 'title' => 'Water pressure', 'body' => 'Open the tap. Ask a neighbour how many hours a day there is water.'],
                ['icon' => 'stove', 'title' => 'Gas and kitchen', 'body' => 'Find out whether it is line gas or a cylinder, and who pays the bill.'],
                ['icon' => 'papers', 'title' => 'Agreement and receipts', 'body' => 'Do not pay before you have read a written agreement. Get a receipt for what you pay.'],
            ],
        ],
        'owner' => [
            'title' => 'Want to rent out your property?',
            'subtitle' => 'List your house, flat, room, shop or office and talk to interested renters directly. Posting is free right now.',
            'sign' => 'To let',
            'button' => 'Post your property',
        ],
        'faq' => [
            'title' => 'Questions people often ask',
            'subtitle' => 'Did not find your answer? Write to us.',
            'items' => [
                ['title' => 'How do I find a property?', 'body' => 'Set an area, a type and the highest rent in the search above, then press "Search". The results page has more filters, such as bedrooms, size and parking.'],
                ['title' => 'How do I post my own property?', 'body' => 'Create an account and press "Post property", then add photos, the rent and the address. Everyone can see the listing once an admin approves it.'],
                ['title' => 'How do I contact an owner?', 'body' => 'Log in and open the listing. You can send a message from the contact box, and call if the owner has given a phone number.'],
                ['title' => 'How does searching by location work?', 'body' => 'Choose a division, district, thana and area. Or, on the map, use your own location or any other point and set how many kilometres around it to search.'],
                ['title' => 'What kinds of property can I find on VaratiyaBD?', 'body' => 'Flats, full houses, rooms, sublets, messes and hostels, as well as shops, showrooms, offices, warehouses and factory space.'],
            ],
        ],
    ],

    'slides' => [
        'hero-dhaka' => 'High-rise buildings in Dhaka under a blue sky',
        'hero-block' => 'A colourful residential block among trees in Savar',
        'hero-living' => 'An open living room with a view of the city',
    ],

    'counters' => [
        'listings' => 'listings open now',
        'owners' => 'owners',
        'renters' => 'renters',
        'areas' => 'areas',
        'verified' => 'verified owners',
        'rented' => 'properties rented out',
    ],

    'names' => [
        'hero' => 'Hero and search',
        'categories' => 'Categories',
        'featured' => 'Selected properties',
        'story' => 'Our story (video)',
        'stats' => 'Our neighbourhood in numbers',
        'map' => 'Map',
        'budget' => 'Budget slider',
        'latest' => 'Latest listings',
        'areas' => 'Areas',
        'how' => 'How it works',
        'approval' => 'How listings are approved',
        'why' => 'Why VaratiyaBD',
        'visit' => 'Viewing checklist',
        'owner' => 'For owners',
        'faq' => 'FAQ',
    ],

    'attributes' => [
        'title' => 'title',
        'subtitle' => 'subtitle',
        'button' => 'button text',
        'items' => 'list',
        'item_title' => 'title in the list',
        'item_body' => 'text in the list',
        'slides' => 'slides',
        'image' => 'picture',
        'alt' => 'picture description',
        'interval' => 'time between slides',
        'limit' => 'number to show',
        'sign' => 'words on the sign or stamp',
        'style' => 'hero style',
        'minimum' => 'smallest number',
        'counters' => 'list of numbers',
        'counter_label' => 'name of the number',
        'properties' => 'selected listings',
        'places' => 'other pages',
        'start' => 'starting budget',
        'ceiling' => 'highest budget',
        'icon' => 'thing in the room',
        'video' => 'YouTube link',
    ],

    'validation' => [
        'layout' => 'The list of sections is not complete. Refresh the page and try again.',
        'counters' => 'Keep at least :min numbers visible.',
        'both_groups' => 'Keep at least one step for renters and one for owners.',
        'image_unknown' => 'This picture is no longer available. Choose a new one.',
        'image_size' => 'The picture must be at least :size pixels, and no side longer than 8000 pixels.',
        'image_missing' => 'Choose a picture.',
        'start' => 'The starting budget cannot be above the highest one.',
        'spot' => 'The same thing in the room is chosen twice. Choose a different one for each tip.',
        'video' => 'This is not a link to a YouTube video. Open the video on YouTube and copy the link under "Share".',
    ],

    'flash' => [
        'saved' => 'The section is saved and live on the home page.',
        'layout_saved' => 'The home page layout is saved.',
        'reset' => 'The section is back to its original text and pictures.',
    ],

];
