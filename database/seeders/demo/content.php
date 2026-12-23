<?php

/**
 * Extra demo content for DemoContentSeeder (local/staging only): information pages and seller reviews.
 * Everything here is invented. No legal text (terms, privacy) is written here on purpose.
 *
 * @return array<string, mixed>
 */
return [
    'pages' => [
        [
            'slug' => 'tenant-tips',
            'status' => 'published',
            'show_in_footer' => true,
            'sort_order' => 1,
            'title_bn' => 'ভাড়াটিয়ার জন্য ১০টি পরামর্শ',
            'title_en' => '10 tips for tenants',
            'lead_bn' => 'বাসা খোঁজা থেকে চুক্তি পর্যন্ত নিরাপদে এগোনোর সহজ কিছু ধাপ।',
            'lead_en' => 'Simple steps to stay safe from searching for a home to signing the agreement.',
            'seo_title_bn' => 'ভাড়াটিয়ার জন্য পরামর্শ',
            'seo_title_en' => 'Tips for tenants',
            'seo_description_bn' => 'বাসা দেখতে যাওয়ার আগে, ভাড়া ঠিক করার সময় এবং চুক্তির আগে কী কী খেয়াল রাখবেন।',
            'seo_description_en' => 'What to check before visiting, when agreeing the rent and before signing.',
            'content_bn' => [
                'sections' => [
                    [
                        'heading' => 'দেখতে যাওয়ার আগে',
                        'paragraphs' => ['বিজ্ঞাপনের ছবি, ঠিকানা ও ভাড়া ভালো করে দেখে নিন। সন্দেহ হলে মালিককে আগে ফোনে প্রশ্ন করুন।'],
                        'items' => ['মানচিত্রে ঠিকানা মিলিয়ে নিন', 'দিনের আলোয় বাসা দেখুন', 'সম্ভব হলে একজন পরিচিতকে সাথে নিন'],
                        'steps' => [],
                    ],
                    [
                        'heading' => 'ভাড়া ও অগ্রিম',
                        'paragraphs' => ['ভাড়া, অগ্রিম, সার্ভিস চার্জ ও গ্যাস-বিদ্যুৎ বিলের হিসাব আগেই লিখিতভাবে জেনে নিন।'],
                        'items' => [],
                        'steps' => ['মোট মাসিক খরচের হিসাব করুন', 'অগ্রিমের পরিমাণ ও ফেরতের শর্ত জানুন', 'টাকা দেওয়ার পর রসিদ নিন'],
                    ],
                ],
                'faqs' => [
                    ['question' => 'দেখার আগে টাকা দিতে হবে কি?', 'answer' => 'না। বাসা নিজে দেখে নিশ্চিত না হয়ে কোনো টাকা দেবেন না।'],
                ],
            ],
            'content_en' => [
                'sections' => [
                    [
                        'heading' => 'Before you visit',
                        'paragraphs' => ['Read the photos, address and rent carefully. If something looks off, ask the owner by phone first.'],
                        'items' => ['Match the address on the map', 'View the home in daylight', 'Take someone you know with you if you can'],
                        'steps' => [],
                    ],
                    [
                        'heading' => 'Rent and advance',
                        'paragraphs' => ['Get the rent, advance, service charge and utility costs in writing before you decide.'],
                        'items' => [],
                        'steps' => ['Work out the total monthly cost', 'Ask how much advance is needed and when it is returned', 'Ask for a receipt for every payment'],
                    ],
                ],
                'faqs' => [
                    ['question' => 'Should I pay before viewing?', 'answer' => 'No. Never pay before you have seen the home yourself.'],
                ],
            ],
        ],
        [
            'slug' => 'landlord-guide',
            'status' => 'published',
            'show_in_footer' => true,
            'sort_order' => 2,
            'title_bn' => 'বাড়িওয়ালার জন্য গাইড',
            'title_en' => 'Guide for property owners',
            'lead_bn' => 'ভালো বিজ্ঞাপন লেখা ও দ্রুত অনুমোদন পাওয়ার উপায়।',
            'lead_en' => 'How to write a good listing and get it approved quickly.',
            'seo_title_bn' => 'বাড়িওয়ালার গাইড',
            'seo_title_en' => 'Owner guide',
            'seo_description_bn' => 'ছবি, বিবরণ ও ভাড়া কীভাবে দিলে বিজ্ঞাপন দ্রুত অনুমোদন পায়।',
            'seo_description_en' => 'How photos, description and rent help a listing get approved faster.',
            'content_bn' => [
                'sections' => [
                    [
                        'heading' => 'ভালো বিজ্ঞাপনের তিনটি জিনিস',
                        'paragraphs' => ['পরিষ্কার ছবি, সঠিক ঠিকানা ও সৎ ভাড়া বিজ্ঞাপনকে বিশ্বাসযোগ্য করে।'],
                        'items' => ['কমপক্ষে ৪টি আসল ছবি দিন', 'ঠিকানা ও মানচিত্রের অবস্থান মিলিয়ে দিন', 'ভাড়া ও অগ্রিম স্পষ্ট লিখুন'],
                        'steps' => [],
                    ],
                    [
                        'heading' => 'বিজ্ঞাপন দেওয়ার ধাপ',
                        'paragraphs' => [],
                        'items' => [],
                        'steps' => ['অ্যাকাউন্ট খুলে অনুমোদনের জন্য অপেক্ষা করুন', 'নতুন বিজ্ঞাপন তৈরি করে তথ্য ও ছবি দিন', 'জমা দিন এবং অ্যাডমিনের অনুমোদনের পর বিজ্ঞাপন সাইটে আসবে'],
                    ],
                ],
                'faqs' => [
                    ['question' => 'বিজ্ঞাপন কতদিন চালু থাকে?', 'answer' => 'অনুমোদনের পর ৬০ দিন। মেয়াদ শেষ হওয়ার আগে নবায়ন করতে পারবেন।'],
                    ['question' => 'বাসা ভাড়া হয়ে গেলে কী করব?', 'answer' => 'বিজ্ঞাপনে "ভাড়া হয়েছে" চিহ্ন দিন, তাহলে সার্চে আর দেখা যাবে না।'],
                ],
            ],
            'content_en' => [
                'sections' => [
                    [
                        'heading' => 'Three things a good listing has',
                        'paragraphs' => ['Clear photos, a correct address and an honest rent make a listing trustworthy.'],
                        'items' => ['Add at least 4 real photos', 'Match the address with the map position', 'State the rent and advance clearly'],
                        'steps' => [],
                    ],
                    [
                        'heading' => 'How to publish',
                        'paragraphs' => [],
                        'items' => [],
                        'steps' => ['Create an account and wait for approval', 'Create a listing with details and photos', 'Submit it; it goes live after an admin approves it'],
                    ],
                ],
                'faqs' => [
                    ['question' => 'How long does a listing stay live?', 'answer' => '60 days after approval. You can renew it before it expires.'],
                    ['question' => 'What if the home is rented?', 'answer' => 'Mark the listing as rented and it disappears from search.'],
                ],
            ],
        ],
        [
            'slug' => 'moving-checklist',
            'status' => 'draft',
            'show_in_footer' => false,
            'sort_order' => 3,
            'title_bn' => 'নতুন বাসায় ওঠার চেকলিস্ট',
            'title_en' => 'Moving-in checklist',
            'lead_bn' => 'খসড়া: নতুন বাসায় ওঠার দিন যা যা দেখে নেবেন।',
            'lead_en' => 'Draft: what to check on moving-in day.',
            'seo_title_bn' => null,
            'seo_title_en' => null,
            'seo_description_bn' => null,
            'seo_description_en' => null,
            'content_bn' => [
                'sections' => [
                    ['heading' => 'প্রথম দিনের কাজ', 'paragraphs' => [], 'items' => ['গ্যাস, পানি ও বিদ্যুৎ চালু আছে কিনা দেখুন', 'দরজা-জানালার তালা পরীক্ষা করুন', 'মিটার রিডিং লিখে রাখুন'], 'steps' => []],
                ],
                'faqs' => [],
            ],
            'content_en' => [
                'sections' => [
                    ['heading' => 'First-day tasks', 'paragraphs' => [], 'items' => ['Check that gas, water and power work', 'Test the door and window locks', 'Note down the meter readings'], 'steps' => []],
                ],
                'faqs' => [],
            ],
        ],
    ],

    /* Review bodies for sellers (bn). Rating is picked by position. */
    'reviews' => [
        ['rating' => 5, 'title' => 'খুব ভালো অভিজ্ঞতা', 'body' => 'মালিক দ্রুত ফোন ধরেছেন এবং বাসাটি ছবির মতোই পেয়েছি। ভাড়া নিয়ে কোনো ঝামেলা হয়নি।'],
        ['rating' => 5, 'title' => 'সৎ ও ভদ্র', 'body' => 'বিজ্ঞাপনে যা লেখা ছিল বাসাটি ঠিক তেমনই। চুক্তির শর্ত আগেই পরিষ্কার করে জানিয়েছেন।'],
        ['rating' => 4, 'title' => 'মোটের ওপর ভালো', 'body' => 'বাসাটি পরিষ্কার ছিল এবং দেখার সময় সহযোগিতা পেয়েছি। শুধু উত্তর পেতে একটু সময় লেগেছে।'],
        ['rating' => 4, 'title' => null, 'body' => 'এলাকাটি নিরাপদ ও বাজার কাছে। মালিক অগ্রিমের হিসাব স্পষ্ট বুঝিয়ে দিয়েছেন।'],
        ['rating' => 5, 'title' => 'নিশ্চিন্তে ভাড়া নেওয়া যায়', 'body' => 'দেখতে যাওয়ার সময় মালিক নিজে উপস্থিত ছিলেন। সব প্রশ্নের উত্তর দিয়েছেন, কোনো লুকোছাপা নেই।'],
        ['rating' => 3, 'title' => 'মোটামুটি', 'body' => 'বাসা ঠিকঠাক ছিল কিন্তু ভাড়া আলোচনার সুযোগ কম। ছবির সাথে বেশ মিল ছিল।'],
        ['rating' => 5, 'title' => 'দ্রুত সাড়া', 'body' => 'একই দিনে বাসা দেখার ব্যবস্থা করে দিয়েছেন। যোগাযোগ করা খুব সহজ ছিল।'],
        ['rating' => 4, 'title' => 'ভালো মালিক', 'body' => 'বাসার সমস্যা জানালে দ্রুত ঠিক করে দেন। আগের বাসার তুলনায় অনেক ভালো অভিজ্ঞতা।'],
        ['rating' => 2, 'title' => 'ছবির সাথে কিছু অমিল', 'body' => 'রান্নাঘরের অবস্থা ছবির মতো ভালো ছিল না। তবে মালিক সমস্যাটা স্বীকার করেছেন।'],
        ['rating' => 5, 'title' => 'অসাধারণ সহযোগিতা', 'body' => 'নতুন শহরে এসে বাসা খুঁজতে অনেক সাহায্য করেছেন। সবাইকে এই মালিকের কথা বলব।'],
        ['rating' => 4, 'title' => null, 'body' => 'বাসাটি ভালো এবং ভাড়া এলাকার তুলনায় ন্যায্য। যোগাযোগে কোনো সমস্যা হয়নি।'],
        ['rating' => 3, 'title' => 'অপেক্ষা করতে হয়েছিল', 'body' => 'বাসা ভালো কিন্তু দেখার সময় নিয়ে দুইবার পরিবর্তন করতে হয়েছে। এটুকু ছাড়া ঠিক ছিল।'],
    ],

    'seller_replies' => [
        'ধন্যবাদ! আপনাকে সেবা দিতে পেরে ভালো লাগলো।',
        'আপনার মতামতের জন্য ধন্যবাদ। পরের বার আরও দ্রুত সাড়া দেওয়ার চেষ্টা করব।',
        'সমস্যাটির জন্য দুঃখিত। রান্নাঘরটি এখন নতুন করে ঠিক করা হয়েছে।',
    ],

    'review_report_note' => 'এই রিভিউয়ের ভাষা আপত্তিকর মনে হয়েছে।',
];
