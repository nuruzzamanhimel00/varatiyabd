<?php

/**
 * Demo content for DemoSeeder (local/staging only). Everything here is invented.
 *
 * @return array<string, mixed>
 */
return [
    'password' => '12345678',

    'admin' => ['name' => 'অ্যাডমিন', 'email' => 'admin@varatiyabd.test', 'phone' => '01700000001'],

    'sellers' => [
        ['name' => 'মোঃ রফিকুল ইসলাম', 'email' => 'rafiqul@varatiyabd.test', 'phone' => '01711000101', 'verified' => true, 'bio' => 'ঢাকায় ১২ বছর ধরে বাড়ি ভাড়ার ব্যবসা করছি। স্বচ্ছ ভাড়া ও দ্রুত সাড়া আমার অঙ্গীকার।'],
        ['name' => 'সুমাইয়া আক্তার', 'email' => 'sumaiya@varatiyabd.test', 'phone' => '01811000102', 'verified' => true, 'bio' => 'পরিবার ও ছাত্রীদের জন্য নিরাপদ আবাসন।'],
        ['name' => 'আব্দুল করিম', 'email' => 'karim@varatiyabd.test', 'phone' => '01911000103', 'verified' => false, 'bio' => null],
        ['name' => 'নাজমা বেগম', 'email' => 'nazma@varatiyabd.test', 'phone' => '01611000104', 'verified' => true, 'bio' => 'চট্টগ্রামে আমার নিজস্ব কয়েকটি ফ্ল্যাট আছে।'],
        ['name' => 'তানভীর আহমেদ', 'email' => 'tanvir@varatiyabd.test', 'phone' => '01511000105', 'verified' => false, 'bio' => 'অফিস ও দোকান ভাড়া দেওয়ার অভিজ্ঞতা আছে।'],
        ['name' => 'ফারজানা ইয়াসমিন', 'email' => 'farzana@varatiyabd.test', 'phone' => '01311000106', 'verified' => true, 'bio' => 'খুলনা ও আশপাশে বাসা ভাড়া।'],
    ],

    'buyers' => [
        ['name' => 'রাকিব হাসান', 'email' => 'rakib@varatiyabd.test', 'phone' => '01722000201'],
        ['name' => 'তাসনিম জাহান', 'email' => 'tasnim@varatiyabd.test', 'phone' => '01822000202'],
        ['name' => 'মেহেদী হাসান', 'email' => 'mehedi@varatiyabd.test', 'phone' => '01922000203'],
        ['name' => 'শারমিন সুলতানা', 'email' => 'sharmin@varatiyabd.test', 'phone' => '01622000204'],
        ['name' => 'ইমরান হোসেন', 'email' => 'imran@varatiyabd.test', 'phone' => '01522000205'],
        ['name' => 'নুসরাত জাহান', 'email' => 'nusrat@varatiyabd.test', 'phone' => '01322000206'],
    ],

    /* Accounts in other moderation states, so the admin user queue is not empty. */
    'queue_users' => [
        ['name' => 'জাহিদ হাসান', 'email' => 'zahid@varatiyabd.test', 'phone' => '01733000301', 'role' => 'seller', 'status' => 'pending'],
        ['name' => 'মারিয়া খাতুন', 'email' => 'maria@varatiyabd.test', 'phone' => '01833000302', 'role' => 'seller', 'status' => 'pending'],
        ['name' => 'সোহেল রানা', 'email' => 'sohel@varatiyabd.test', 'phone' => '01933000303', 'role' => 'buyer', 'status' => 'pending'],
        ['name' => 'আনোয়ার হোসেন', 'email' => 'anwar@varatiyabd.test', 'phone' => '01633000304', 'role' => 'seller', 'status' => 'rejected', 'reason' => 'পরিচয়ের তথ্য যাচাই করা যায়নি।'],
        ['name' => 'বিপ্লব দাস', 'email' => 'biplob@varatiyabd.test', 'phone' => '01533000305', 'role' => 'seller', 'status' => 'suspended', 'reason' => 'একাধিক অভিযোগের তদন্ত চলছে।'],
    ],

    /*
     * Listing kinds. `image_groups` are folders under database/seeders/demo/images, in display order (first = cover).
     * `rent` is the Dhaka monthly range in taka; other districts are scaled by the district factor below.
     */
    'district_plan' => ['dhaka', 'dhaka', 'chattogram', 'dhaka', 'khulna', 'dhaka', 'chattogram', 'dhaka'],
    'district_factor' => ['dhaka' => 1.0, 'chattogram' => 0.8, 'khulna' => 0.55],

    'kinds' => [
        [
            'key' => 'flat', 'count' => 14, 'category' => 'residential', 'subcategory' => 'flat-apartment',
            'groups' => ['apartment-exterior', 'apartment-living', 'apartment-bedroom', 'apartment-kitchen', 'apartment-bathroom', 'balcony-view'],
            'images' => 5, 'beds' => [2, 4], 'baths' => [1, 3], 'size' => [750, 1800], 'rent' => [12000, 45000], 'floors' => [2, 10],
            'title_bn' => ['{area}-এ {beds} বেডরুমের আলোবাতাসপূর্ণ ফ্ল্যাট ভাড়া', '{area}-এ সুন্দর {beds} রুমের ফ্ল্যাট ভাড়া হবে', '{area}-এ নিরিবিলি পরিবেশে {beds} বেডরুমের অ্যাপার্টমেন্ট'],
            'title_en' => '{beds} bedroom flat for rent in {area_en}',
            'desc_bn' => ['দক্ষিণমুখী খোলামেলা ফ্ল্যাট। প্রতিটি রুমে পর্যাপ্ত আলো-বাতাস, আলাদা ডাইনিং স্পেস ও প্রশস্ত বারান্দা আছে। ২৪ ঘণ্টা গ্যাস ও পানির ব্যবস্থা। লিফট ও নিরাপত্তা প্রহরী আছে।', 'মূল সড়ক থেকে মাত্র ৫ মিনিটের হাঁটা পথ। আশপাশে স্কুল, বাজার ও হাসপাতাল আছে। ছোট পরিবারের জন্য আদর্শ। আগামী মাসের ১ তারিখ থেকে ওঠা যাবে।', 'নতুন রং করা ফ্ল্যাট, টাইলস ও ফিটিংস নতুন। রান্নাঘরে কেবিনেট ও চিমনির ব্যবস্থা আছে। গাড়ি রাখার জায়গা আছে। বাড়িওয়ালা নিচতলায় থাকেন।'],
            'tenant' => ['family', 'family', 'any'],
        ],
        [
            'key' => 'house', 'count' => 3, 'category' => 'residential', 'subcategory' => 'full-house',
            'groups' => ['house-exterior', 'apartment-living', 'apartment-bedroom', 'apartment-kitchen'],
            'images' => 4, 'beds' => [4, 6], 'baths' => [3, 5], 'size' => [1800, 3200], 'rent' => [35000, 90000], 'floors' => [1, 3],
            'title_bn' => ['{area}-এ পুরো বাড়ি ভাড়া, {beds} বেডরুম', '{area}-এ নিজস্ব গেটসহ দোতলা বাড়ি ভাড়া'],
            'title_en' => 'full house for rent in {area_en}',
            'desc_bn' => ['নিজস্ব গেট ও উঠান সহ পুরো বাড়ি। বড় পরিবার বা অফিসের জন্য উপযুক্ত। নিরাপদ এলাকা, সার্বক্ষণিক পানি ও গ্যাস সংযোগ আছে।'],
            'tenant' => ['family'],
        ],
        [
            'key' => 'single-room', 'count' => 3, 'category' => 'residential', 'subcategory' => 'single-room',
            'groups' => ['apartment-bedroom', 'apartment-bathroom', 'room-shared'],
            'images' => 3, 'beds' => [1, 1], 'baths' => [1, 1], 'size' => [150, 260], 'rent' => [4000, 9000], 'floors' => [1, 5],
            'title_bn' => ['{area}-এ সিঙ্গেল রুম ভাড়া', '{area}-এ সংযুক্ত বাথরুমসহ একক রুম ভাড়া'],
            'title_en' => 'single room for rent in {area_en}',
            'desc_bn' => ['পরিষ্কার-পরিচ্ছন্ন রুম, সংযুক্ত বাথরুম। বিদ্যুৎ বিল আলাদা মিটারে। কর্মজীবী বা শিক্ষার্থীদের জন্য উপযুক্ত।'],
            'tenant' => ['any', 'bachelor'],
        ],
        [
            'key' => 'sublet', 'count' => 2, 'category' => 'residential', 'subcategory' => 'sublet',
            'groups' => ['apartment-bedroom', 'apartment-living', 'apartment-bathroom'],
            'images' => 3, 'beds' => [1, 2], 'baths' => [1, 1], 'size' => [300, 600], 'rent' => [7000, 15000], 'floors' => [2, 7],
            'title_bn' => ['{area}-এ ফ্ল্যাটের একটি রুম সাবলেট দেওয়া হবে'],
            'title_en' => 'sublet room in {area_en}',
            'desc_bn' => ['ফ্ল্যাট শেয়ার করে থাকার জন্য একটি রুম খালি আছে। রান্নাঘর ও ড্রয়িং রুম শেয়ার করতে হবে। ওয়াইফাই সংযোগ আছে।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'bachelor', 'count' => 3, 'category' => 'residential', 'subcategory' => 'bachelor-room',
            'groups' => ['apartment-bedroom', 'room-shared', 'apartment-bathroom'],
            'images' => 3, 'beds' => [1, 2], 'baths' => [1, 1], 'size' => [200, 450], 'rent' => [5000, 12000], 'floors' => [1, 6],
            'title_bn' => ['{area}-এ ব্যাচেলরদের জন্য রুম ভাড়া', '{area}-এ চাকরিজীবী ব্যাচেলরদের জন্য সিট খালি'],
            'title_en' => 'bachelor room for rent in {area_en}',
            'desc_bn' => ['শুধু ব্যাচেলর ছেলেদের জন্য। বাসার নিয়ম মেনে চলতে হবে। রাত ১১টার মধ্যে গেট বন্ধ হয়। গ্যাস ও পানি ২৪ ঘণ্টা।'],
            'tenant' => ['bachelor'],
        ],
        [
            'key' => 'family-room', 'count' => 2, 'category' => 'residential', 'subcategory' => 'family-room',
            'groups' => ['apartment-bedroom', 'apartment-kitchen', 'apartment-bathroom'],
            'images' => 3, 'beds' => [1, 2], 'baths' => [1, 1], 'size' => [350, 650], 'rent' => [8000, 16000], 'floors' => [1, 5],
            'title_bn' => ['{area}-এ ছোট পরিবারের জন্য {beds} রুমের বাসা ভাড়া'],
            'title_en' => 'family room for rent in {area_en}',
            'desc_bn' => ['ছোট পরিবারের জন্য আলাদা রান্নাঘর ও বাথরুমসহ বাসা। শান্ত পরিবেশ, মূল সড়কের কাছেই।'],
            'tenant' => ['family'],
        ],
        [
            'key' => 'mess', 'count' => 2, 'category' => 'residential', 'subcategory' => 'mess',
            'groups' => ['room-shared', 'apartment-bathroom'],
            'images' => 3, 'beds' => [3, 5], 'baths' => [2, 3], 'size' => [700, 1100], 'rent' => [2500, 4500], 'floors' => [2, 5],
            'title_bn' => ['{area}-এ ছাত্রদের মেসে সিট খালি, খাবারসহ'],
            'title_en' => 'mess seat available in {area_en}',
            'desc_bn' => ['ছাত্র ও চাকরিজীবীদের জন্য ঘরোয়া খাবারসহ মেস। প্রতিটি সিটে আলাদা খাট, আলমারি ও পড়ার টেবিল।'],
            'tenant' => ['bachelor'],
            'attributes' => ['seat_count' => 6, 'meals_included' => true],
        ],
        [
            'key' => 'hostel', 'count' => 2, 'category' => 'residential', 'subcategory' => 'hostel',
            'groups' => ['room-shared', 'apartment-bathroom', 'apartment-living'],
            'images' => 3, 'beds' => [4, 8], 'baths' => [3, 4], 'size' => [900, 1500], 'rent' => [3000, 6000], 'floors' => [2, 6],
            'title_bn' => ['{area}-এ নিরাপদ হোস্টেলে সিট ভাড়া'],
            'title_en' => 'hostel seat for rent in {area_en}',
            'desc_bn' => ['সিসিটিভি নজরদারি ও নিরাপত্তা প্রহরী আছে। প্রতি রুমে ২-৪টি সিট। ওয়াইফাই ও জেনারেটরের সুবিধা আছে।'],
            'tenant' => ['any'],
            'attributes' => ['seat_count' => 20, 'meals_included' => false],
        ],
        [
            'key' => 'shop', 'count' => 3, 'category' => 'commercial', 'subcategory' => 'shop',
            'groups' => ['shop-commercial'],
            'images' => 3, 'beds' => null, 'baths' => null, 'size' => [150, 500], 'rent' => [15000, 60000], 'floors' => [1, 2],
            'title_bn' => ['{area}-এ মূল সড়কের পাশে দোকান ভাড়া', '{area}-এ ব্যস্ত বাজারে দোকান ভাড়া হবে'],
            'title_en' => 'shop for rent in {area_en}',
            'desc_bn' => ['মূল সড়কের ওপর, প্রচুর পথচারী চলাচল। শাটারসহ দোকান, আলাদা বিদ্যুৎ মিটার। যেকোনো ব্যবসার জন্য উপযুক্ত।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'showroom', 'count' => 1, 'category' => 'commercial', 'subcategory' => 'showroom',
            'groups' => ['shop-commercial'],
            'images' => 3, 'beds' => null, 'baths' => null, 'size' => [800, 1500], 'rent' => [60000, 120000], 'floors' => [1, 1],
            'title_bn' => ['{area}-এ কাচঘেরা শোরুম ভাড়া'],
            'title_en' => 'showroom for rent in {area_en}',
            'desc_bn' => ['নিচতলায় প্রশস্ত শোরুম, কাচের সম্মুখভাগ। পার্কিং সুবিধা আছে। ফার্নিচার, পোশাক বা ইলেকট্রনিক্স ব্যবসার জন্য উপযুক্ত।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'restaurant', 'count' => 1, 'category' => 'commercial', 'subcategory' => 'restaurant-space',
            'groups' => ['shop-commercial'],
            'images' => 3, 'beds' => null, 'baths' => null, 'size' => [900, 1600], 'rent' => [50000, 100000], 'floors' => [1, 2],
            'title_bn' => ['{area}-এ রেস্টুরেন্টের জায়গা ভাড়া'],
            'title_en' => 'restaurant space for rent in {area_en}',
            'desc_bn' => ['রান্নাঘরের আলাদা সংযোগসহ রেস্টুরেন্টের জন্য প্রস্তুত জায়গা। গ্যাস লাইন ও এক্সজস্ট ব্যবস্থা আছে।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'office', 'count' => 3, 'category' => 'office', 'subcategory' => 'office-space',
            'groups' => ['office-space'],
            'images' => 4, 'beds' => null, 'baths' => [1, 2], 'size' => [600, 2200], 'rent' => [25000, 110000], 'floors' => [2, 9],
            'title_bn' => ['{area}-এ সাজানো অফিস স্পেস ভাড়া', '{area}-এ আধুনিক অফিস ভাড়া হবে'],
            'title_en' => 'office space for rent in {area_en}',
            'desc_bn' => ['লিফটসহ বাণিজ্যিক ভবনে অফিস। জেনারেটর ব্যাকআপ, ইন্টারনেট সংযোগ ও কনফারেন্স রুম আছে। ২৪ ঘণ্টা নিরাপত্তা।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'coworking', 'count' => 1, 'category' => 'office', 'subcategory' => 'co-working-space',
            'groups' => ['office-space'],
            'images' => 4, 'beds' => null, 'baths' => [1, 2], 'size' => [1000, 2000], 'rent' => [30000, 70000], 'floors' => [3, 8],
            'title_bn' => ['{area}-এ ফ্রিল্যান্সার ও স্টার্টআপের জন্য কো-ওয়ার্কিং স্পেস'],
            'title_en' => 'co-working space in {area_en}',
            'desc_bn' => ['দ্রুতগতির ইন্টারনেট, মিটিং রুম ও কফি কর্নার। দৈনিক বা মাসিক ভিত্তিতে ডেস্ক ভাড়া পাওয়া যায়।'],
            'tenant' => ['any'],
        ],
        [
            'key' => 'storage', 'count' => 1, 'category' => 'industrial', 'subcategory' => 'storage-space',
            'groups' => ['garage-parking'],
            'images' => 2, 'beds' => null, 'baths' => null, 'size' => [800, 2500], 'rent' => [20000, 55000], 'floors' => [1, 1],
            'title_bn' => ['{area}-এ গুদাম ও স্টোরেজ স্পেস ভাড়া'],
            'title_en' => 'storage space for rent in {area_en}',
            'desc_bn' => ['ট্রাক ঢোকার মতো প্রশস্ত প্রবেশপথ, শুকনো ও নিরাপদ গুদাম। ছোট ব্যবসায়ী বা অনলাইন বিক্রেতাদের জন্য উপযুক্ত।'],
            'tenant' => ['any'],
        ],
    ],

    /* Statuses among all listings (the first listing of every kind is always approved). */
    'status_mix' => ['pending' => 4, 'rejected' => 2, 'changes_requested' => 1, 'rented' => 3, 'expired' => 1, 'draft' => 1],

    'rejection_reasons' => ['ছবিগুলো বিবরণের সাথে মেলেনি। অনুগ্রহ করে আসল ছবি দিন।', 'ভাড়ার পরিমাণ এলাকার তুলনায় অস্বাভাবিক। সঠিক তথ্য দিন।'],
    'changes_notes' => ['ঠিকানা আরও স্পষ্ট করে লিখুন এবং রান্নাঘরের ছবি যোগ করুন।'],

    'inquiry_messages' => [
        'আমি বাসাটি দেখতে চাই। কখন আসতে পারি?',
        'ভাড়া কি আলোচনা সাপেক্ষে? আগামী মাসের ১ তারিখ থেকে ওঠা যাবে কি?',
        'গ্যাস ও পানির ব্যবস্থা কেমন? বিস্তারিত জানাবেন।',
        'আমরা তিনজনের ছোট পরিবার। আমাদের জন্য উপযুক্ত হবে কি?',
        'অ্যাডভান্স কত দিতে হবে এবং কতদিনের চুক্তি?',
        'বাসাটি এখনো খালি আছে তো? আজ বিকেলে দেখতে যেতে চাই।',
    ],

    'report_details' => [
        'ছবির সাথে আসল বাসার মিল নেই।',
        'ভাড়া বিজ্ঞাপনে যা লেখা, ফোনে তার চেয়ে বেশি চাইছে।',
        'বাসাটি ইতিমধ্যে ভাড়া হয়ে গেছে, তবু বিজ্ঞাপন সরানো হয়নি।',
        'ঠিকানা মানচিত্রের অবস্থানের সাথে মেলে না।',
    ],

    'visit_messages' => [
        'শনিবার সকালে বাসাটি দেখতে চাই। সময় হবে কি?',
        'আমরা দুইজন দেখতে আসব। বিকেলের দিকে সুবিধা হবে।',
        'অফিস ছুটির পর সন্ধ্যায় দেখতে পারলে ভালো হয়।',
        'পরিবারসহ একবার দেখতে চাই, কোন সময়টা ঠিক হবে?',
    ],

    'visit_notes' => [
        'ওই দিন আমি বাইরে থাকব, অন্য দিন আসুন।',
        'বাসাটি আগামী সপ্তাহে খালি হবে, তখন আসুন।',
    ],

    'saved_searches' => [
        ['name' => 'মিরপুরে ২ বেডরুমের ফ্ল্যাট', 'criteria' => ['bedrooms' => 2, 'max_rent' => 25000]],
        ['name' => '১৫ হাজারের মধ্যে রুম', 'criteria' => ['max_rent' => 15000]],
        ['name' => 'পার্কিংসহ ফ্ল্যাট (অ্যাডমিন যাচাইকৃত)', 'criteria' => ['parking' => true, 'verified' => true, 'bedrooms' => 3]],
        ['name' => 'ঢাকায় ছোট পরিবারের জন্য বাসা', 'criteria' => ['min_rent' => 12000, 'max_rent' => 30000, 'tenant_type' => 'family']],
    ],

    'tickets' => [
        ['category' => 'account_issue', 'subject' => 'আমার অ্যাকাউন্টের ফোন নম্বর বদলাতে চাই', 'description' => 'পুরোনো নম্বরটি আর ব্যবহার করছি না। নতুন নম্বর দিয়ে প্রোফাইল হালনাগাদ করতে চাই, কীভাবে করব?', 'reply' => 'প্রোফাইল পাতার "যোগাযোগ" অংশ থেকে নম্বর বদলাতে পারবেন। সমস্যা হলে জানান।'],
        ['category' => 'property_listing_issue', 'subject' => 'বিজ্ঞাপন অনুমোদনে দেরি হচ্ছে', 'description' => 'দুই দিন আগে বিজ্ঞাপন জমা দিয়েছি, এখনো অনুমোদন হয়নি। কোনো তথ্য কম আছে কি?', 'reply' => 'আপনার বিজ্ঞাপনটি পর্যালোচনায় আছে। আজকের মধ্যে ফলাফল জানানো হবে।'],
        ['category' => 'fake_listing', 'subject' => 'একটি বিজ্ঞাপনের ছবি ভুয়া মনে হচ্ছে', 'description' => 'মিরপুরের একটি ফ্ল্যাটের ছবি অন্য সাইটেও দেখেছি। দয়া করে যাচাই করুন।', 'reply' => 'ধন্যবাদ, বিজ্ঞাপনটি আমরা যাচাই করছি।'],
        ['category' => 'technical_issue', 'subject' => 'মোবাইলে ছবি আপলোড হচ্ছে না', 'description' => 'ফোন থেকে ছবি দিলে "আপলোড ব্যর্থ" লেখা আসে। ছবির আকার ২ এমবির মতো।', 'reply' => 'ছবি ছোট করে আবার চেষ্টা করুন। তবুও না হলে ফোনের মডেল জানান।'],
        ['category' => 'login_issue', 'subject' => 'পাসওয়ার্ড রিসেট ইমেইল পাচ্ছি না', 'description' => 'ইনবক্স ও স্প্যাম দুটোই দেখেছি, কোনো ইমেইল আসেনি।', 'reply' => 'ইমেইল ঠিকানাটি যাচাই করে আবার পাঠানো হয়েছে।'],
    ],

    'contact_messages' => [
        ['name' => 'আরিফুল ইসলাম', 'email' => 'arif.contact@example.test', 'subject' => 'বিজ্ঞাপন দেওয়ার খরচ কত?', 'message' => 'আমি একটি বাড়ির দুটি ফ্ল্যাট ভাড়া দিতে চাই। বিজ্ঞাপনে কোনো খরচ আছে কি?'],
        ['name' => 'সুমাইয়া আক্তার', 'email' => 'sumaiya.contact@example.test', 'subject' => 'হোস্টেল বিজ্ঞাপনের নিয়ম', 'message' => 'মেয়েদের হোস্টেলের বিজ্ঞাপনে কী কী তথ্য দিতে হবে জানতে চাই।'],
        ['name' => 'ইমরান হোসেন', 'email' => 'imran.contact@example.test', 'subject' => 'সাইটে সমস্যা জানাতে চাই', 'message' => 'মানচিত্রে সার্চ করলে কিছু মার্কার ভুল জায়গায় দেখাচ্ছে।'],
        ['name' => 'তাসনিম জাহান', 'email' => 'tasnim.contact@example.test', 'subject' => 'ধন্যবাদ', 'message' => 'আপনাদের সাইট থেকে সহজেই বাসা পেয়েছি। ধন্যবাদ।'],
    ],
];
