<?php

return [
    'seo' => [
        'title' => ':name - seller profile',
        'description' => ':name has :count active rental listings on VaratiyaBD. Member since :year. See their current listings and contact them through each listing.',
        'descriptionEmpty' => ':name is a seller on VaratiyaBD (member since :year). There are no active rental listings right now.',
    ],

    'explainer' => [
        'admin_verified' => 'This badge means a VaratiyaBD admin checked the account holder\'s identity and contact details. It does not confirm ownership of any property.',
    ],

    'admin' => [
        'verified' => ':name now has the "Verified by VaratiyaBD admin" badge.',
        'unverified' => 'The "Verified by VaratiyaBD admin" badge was removed from :name.',
        'invalid' => 'This verification change is not possible for this account.',
    ],

    'mail' => [
        'verified' => [
            'subject' => 'Your account is now verified by VaratiyaBD',
            'line' => 'A VaratiyaBD admin verified your account. A "Verified by VaratiyaBD admin" badge now shows on your profile and listings.',
            'action' => 'Open VaratiyaBD',
        ],
    ],
];
