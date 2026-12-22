<?php

/**
 * The 8 divisions and 64 districts of Bangladesh.
 *
 * Each division: slug, name_bn, name_en, districts. Each district is
 * [slug, name_bn, name_en]. Lists are in English alphabetical order.
 *
 * @return list<array{slug: string, name_bn: string, name_en: string, districts: list<array{0: string, 1: string, 2: string}>}>
 */
return [
    [
        'slug' => 'barishal', 'name_bn' => 'বরিশাল', 'name_en' => 'Barishal',
        'districts' => [
            ['barguna', 'বরগুনা', 'Barguna'],
            ['barishal', 'বরিশাল', 'Barishal'],
            ['bhola', 'ভোলা', 'Bhola'],
            ['jhalokati', 'ঝালকাঠি', 'Jhalokati'],
            ['patuakhali', 'পটুয়াখালী', 'Patuakhali'],
            ['pirojpur', 'পিরোজপুর', 'Pirojpur'],
        ],
    ],
    [
        'slug' => 'chattogram', 'name_bn' => 'চট্টগ্রাম', 'name_en' => 'Chattogram',
        'districts' => [
            ['bandarban', 'বান্দরবান', 'Bandarban'],
            ['brahmanbaria', 'ব্রাহ্মণবাড়িয়া', 'Brahmanbaria'],
            ['chandpur', 'চাঁদপুর', 'Chandpur'],
            ['chattogram', 'চট্টগ্রাম', 'Chattogram'],
            ['coxs-bazar', 'কক্সবাজার', "Cox's Bazar"],
            ['cumilla', 'কুমিল্লা', 'Cumilla'],
            ['feni', 'ফেনী', 'Feni'],
            ['khagrachhari', 'খাগড়াছড়ি', 'Khagrachhari'],
            ['lakshmipur', 'লক্ষ্মীপুর', 'Lakshmipur'],
            ['noakhali', 'নোয়াখালী', 'Noakhali'],
            ['rangamati', 'রাঙ্গামাটি', 'Rangamati'],
        ],
    ],
    [
        'slug' => 'dhaka', 'name_bn' => 'ঢাকা', 'name_en' => 'Dhaka',
        'districts' => [
            ['dhaka', 'ঢাকা', 'Dhaka'],
            ['faridpur', 'ফরিদপুর', 'Faridpur'],
            ['gazipur', 'গাজীপুর', 'Gazipur'],
            ['gopalganj', 'গোপালগঞ্জ', 'Gopalganj'],
            ['kishoreganj', 'কিশোরগঞ্জ', 'Kishoreganj'],
            ['madaripur', 'মাদারীপুর', 'Madaripur'],
            ['manikganj', 'মানিকগঞ্জ', 'Manikganj'],
            ['munshiganj', 'মুন্সিগঞ্জ', 'Munshiganj'],
            ['narayanganj', 'নারায়ণগঞ্জ', 'Narayanganj'],
            ['narsingdi', 'নরসিংদী', 'Narsingdi'],
            ['rajbari', 'রাজবাড়ী', 'Rajbari'],
            ['shariatpur', 'শরীয়তপুর', 'Shariatpur'],
            ['tangail', 'টাঙ্গাইল', 'Tangail'],
        ],
    ],
    [
        'slug' => 'khulna', 'name_bn' => 'খুলনা', 'name_en' => 'Khulna',
        'districts' => [
            ['bagerhat', 'বাগেরহাট', 'Bagerhat'],
            ['chuadanga', 'চুয়াডাঙ্গা', 'Chuadanga'],
            ['jashore', 'যশোর', 'Jashore'],
            ['jhenaidah', 'ঝিনাইদহ', 'Jhenaidah'],
            ['khulna', 'খুলনা', 'Khulna'],
            ['kushtia', 'কুষ্টিয়া', 'Kushtia'],
            ['magura', 'মাগুরা', 'Magura'],
            ['meherpur', 'মেহেরপুর', 'Meherpur'],
            ['narail', 'নড়াইল', 'Narail'],
            ['satkhira', 'সাতক্ষীরা', 'Satkhira'],
        ],
    ],
    [
        'slug' => 'mymensingh', 'name_bn' => 'ময়মনসিংহ', 'name_en' => 'Mymensingh',
        'districts' => [
            ['jamalpur', 'জামালপুর', 'Jamalpur'],
            ['mymensingh', 'ময়মনসিংহ', 'Mymensingh'],
            ['netrokona', 'নেত্রকোণা', 'Netrokona'],
            ['sherpur', 'শেরপুর', 'Sherpur'],
        ],
    ],
    [
        'slug' => 'rajshahi', 'name_bn' => 'রাজশাহী', 'name_en' => 'Rajshahi',
        'districts' => [
            ['bogura', 'বগুড়া', 'Bogura'],
            ['chapainawabganj', 'চাঁপাইনবাবগঞ্জ', 'Chapainawabganj'],
            ['joypurhat', 'জয়পুরহাট', 'Joypurhat'],
            ['naogaon', 'নওগাঁ', 'Naogaon'],
            ['natore', 'নাটোর', 'Natore'],
            ['pabna', 'পাবনা', 'Pabna'],
            ['rajshahi', 'রাজশাহী', 'Rajshahi'],
            ['sirajganj', 'সিরাজগঞ্জ', 'Sirajganj'],
        ],
    ],
    [
        'slug' => 'rangpur', 'name_bn' => 'রংপুর', 'name_en' => 'Rangpur',
        'districts' => [
            ['dinajpur', 'দিনাজপুর', 'Dinajpur'],
            ['gaibandha', 'গাইবান্ধা', 'Gaibandha'],
            ['kurigram', 'কুড়িগ্রাম', 'Kurigram'],
            ['lalmonirhat', 'লালমনিরহাট', 'Lalmonirhat'],
            ['nilphamari', 'নীলফামারী', 'Nilphamari'],
            ['panchagarh', 'পঞ্চগড়', 'Panchagarh'],
            ['rangpur', 'রংপুর', 'Rangpur'],
            ['thakurgaon', 'ঠাকুরগাঁও', 'Thakurgaon'],
        ],
    ],
    [
        'slug' => 'sylhet', 'name_bn' => 'সিলেট', 'name_en' => 'Sylhet',
        'districts' => [
            ['habiganj', 'হবিগঞ্জ', 'Habiganj'],
            ['moulvibazar', 'মৌলভীবাজার', 'Moulvibazar'],
            ['sunamganj', 'সুনামগঞ্জ', 'Sunamganj'],
            ['sylhet', 'সিলেট', 'Sylhet'],
        ],
    ],
];
