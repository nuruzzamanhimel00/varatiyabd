<?php

$facing = [
    'key' => 'facing', 'label_bn' => 'কোনমুখী', 'label_en' => 'Facing', 'type' => 'select', 'filterable' => true,
    'options' => [
        ['east', 'পূর্ব', 'East'],
        ['west', 'পশ্চিম', 'West'],
        ['north', 'উত্তর', 'North'],
        ['south', 'দক্ষিণ', 'South'],
        ['north-east', 'উত্তর-পূর্ব', 'North-East'],
        ['north-west', 'উত্তর-পশ্চিম', 'North-West'],
        ['south-east', 'দক্ষিণ-পূর্ব', 'South-East'],
        ['south-west', 'দক্ষিণ-পশ্চিম', 'South-West'],
    ],
];

$generator = ['key' => 'generator', 'label_bn' => 'জেনারেটর', 'label_en' => 'Generator', 'type' => 'boolean', 'filterable' => true];
$securityGuard = ['key' => 'security_guard', 'label_bn' => 'নিরাপত্তা প্রহরী', 'label_en' => 'Security guard', 'type' => 'boolean', 'filterable' => true];
$cctv = ['key' => 'cctv', 'label_bn' => 'সিসিটিভি', 'label_en' => 'CCTV', 'type' => 'boolean', 'filterable' => false];
$fireSafety = ['key' => 'fire_safety', 'label_bn' => 'অগ্নি নিরাপত্তা ব্যবস্থা', 'label_en' => 'Fire safety', 'type' => 'boolean', 'filterable' => false];
$internet = ['key' => 'internet_ready', 'label_bn' => 'ইন্টারনেট সংযোগ', 'label_en' => 'Internet connection', 'type' => 'boolean', 'filterable' => false];
$electricityType = [
    'key' => 'electricity_type', 'label_bn' => 'বিদ্যুৎ সংযোগ', 'label_en' => 'Electricity connection', 'type' => 'select', 'filterable' => false,
    'options' => [
        ['single-phase', 'সিঙ্গেল ফেজ', 'Single phase'],
        ['three-phase', 'থ্রি ফেজ', 'Three phase'],
    ],
];

/**
 * Category-specific attribute definitions (SRS section 25.1).
 *
 * Only attributes that are NOT real columns on `properties`: bedrooms,
 * bathrooms, balcony, floor, size, furnishing, parking, lift and the money
 * fields already exist there. Types: text, number, select, boolean.
 * `select` options are [value, label_bn, label_en].
 *
 * Each attribute: key, label_bn, label_en, type, filterable, options and an
 * optional `subcategories` list of subcategory slugs of the same category it is
 * limited to (omit it for an attribute that applies to the whole category).
 *
 * @return array<string, list<array{key: string, label_bn: string, label_en: string, type: string, filterable: bool, options?: list<array{0: string, 1: string, 2: string}>, subcategories?: list<string>}>>
 */
return [
    'residential' => [
        $facing,
        [
            'key' => 'gas_supply', 'label_bn' => 'গ্যাস সংযোগ', 'label_en' => 'Gas supply', 'type' => 'select', 'filterable' => true,
            'options' => [
                ['pipeline', 'লাইনের গ্যাস', 'Pipeline gas'],
                ['cylinder', 'সিলিন্ডার গ্যাস', 'Cylinder gas'],
                ['none', 'নেই', 'None'],
            ],
        ],
        [
            'key' => 'water_supply', 'label_bn' => 'পানির উৎস', 'label_en' => 'Water supply', 'type' => 'select', 'filterable' => false,
            'options' => [
                ['wasa', 'ওয়াসা', 'WASA'],
                ['tubewell', 'গভীর নলকূপ', 'Deep tubewell'],
                ['both', 'ওয়াসা ও নলকূপ', 'WASA and tubewell'],
            ],
        ],
        $generator,
        $securityGuard,
        $cctv,
        $internet,
        ['key' => 'pets_allowed', 'label_bn' => 'পোষা প্রাণী অনুমোদিত', 'label_en' => 'Pets allowed', 'type' => 'boolean', 'filterable' => false],
        ['key' => 'seat_count', 'label_bn' => 'সিট সংখ্যা (মেস/হোস্টেল)', 'label_en' => 'Seat count (mess/hostel)', 'type' => 'number', 'filterable' => false, 'subcategories' => ['mess', 'hostel']],
        ['key' => 'meals_included', 'label_bn' => 'খাবার অন্তর্ভুক্ত (মেস/হোস্টেল)', 'label_en' => 'Meals included (mess/hostel)', 'type' => 'boolean', 'filterable' => false, 'subcategories' => ['mess', 'hostel']],
    ],
    'commercial' => [
        ['key' => 'frontage_ft', 'label_bn' => 'সামনের প্রস্থ (ফুট)', 'label_en' => 'Frontage (ft)', 'type' => 'number', 'filterable' => false],
        $electricityType,
        [
            'key' => 'commercial_usage_type', 'label_bn' => 'ব্যবসার ধরন', 'label_en' => 'Commercial usage type', 'type' => 'select', 'filterable' => true,
            'options' => [
                ['retail', 'খুচরা বিক্রয়', 'Retail'],
                ['restaurant', 'রেস্টুরেন্ট / ক্যাফে', 'Restaurant / cafe'],
                ['showroom', 'শোরুম', 'Showroom'],
                ['pharmacy', 'ফার্মেসি', 'Pharmacy'],
                ['salon', 'সেলুন / পার্লার', 'Salon / parlour'],
                ['bank-atm', 'ব্যাংক / এটিএম', 'Bank / ATM'],
                ['other', 'অন্যান্য', 'Other'],
            ],
        ],
        ['key' => 'road_facing', 'label_bn' => 'মূল সড়কের পাশে', 'label_en' => 'Main road facing', 'type' => 'boolean', 'filterable' => true],
        ['key' => 'has_shutter', 'label_bn' => 'শাটার আছে', 'label_en' => 'Has shutter', 'type' => 'boolean', 'filterable' => false],
        $generator,
        $securityGuard,
        $cctv,
    ],
    'office' => [
        ['key' => 'workstation_count', 'label_bn' => 'কর্মস্থান / ডেস্ক সংখ্যা', 'label_en' => 'Workstations', 'type' => 'number', 'filterable' => false],
        ['key' => 'conference_room', 'label_bn' => 'কনফারেন্স রুম', 'label_en' => 'Conference room', 'type' => 'boolean', 'filterable' => true],
        ['key' => 'reception_area', 'label_bn' => 'রিসিপশন এলাকা', 'label_en' => 'Reception area', 'type' => 'boolean', 'filterable' => false],
        ['key' => 'air_conditioning', 'label_bn' => 'এয়ার কন্ডিশনিং', 'label_en' => 'Air conditioning', 'type' => 'boolean', 'filterable' => true],
        $internet,
        $electricityType,
        $generator,
        $securityGuard,
        $cctv,
        $fireSafety,
        ['key' => 'access_24_7', 'label_bn' => '২৪ ঘণ্টা প্রবেশাধিকার', 'label_en' => '24/7 access', 'type' => 'boolean', 'filterable' => false],
    ],
    'industrial' => [
        ['key' => 'loading_unloading', 'label_bn' => 'মাল ওঠানো-নামানোর সুবিধা', 'label_en' => 'Loading / unloading facility', 'type' => 'boolean', 'filterable' => true],
        [
            'key' => 'vehicle_access', 'label_bn' => 'গাড়ি প্রবেশের সুবিধা', 'label_en' => 'Vehicle access', 'type' => 'select', 'filterable' => true,
            'options' => [
                ['truck', 'ট্রাক', 'Truck'],
                ['pickup', 'পিকআপ', 'Pickup'],
                ['covered-van', 'কাভার্ড ভ্যান', 'Covered van'],
                ['small-vehicle', 'ছোট যানবাহন', 'Small vehicle only'],
            ],
        ],
        ['key' => 'electricity_capacity_kw', 'label_bn' => 'বিদ্যুৎ ক্ষমতা (কিলোওয়াট)', 'label_en' => 'Electricity capacity (kW)', 'type' => 'number', 'filterable' => false],
        [
            'key' => 'storage_type', 'label_bn' => 'সংরক্ষণের ধরন', 'label_en' => 'Storage type', 'type' => 'select', 'filterable' => true,
            'options' => [
                ['dry', 'শুকনো পণ্য', 'Dry goods'],
                ['cold', 'হিমাগার', 'Cold storage'],
                ['hazardous', 'ঝুঁকিপূর্ণ পণ্য', 'Hazardous goods'],
                ['open-yard', 'খোলা চত্বর', 'Open yard'],
                ['mixed', 'মিশ্র', 'Mixed'],
            ],
        ],
        ['key' => 'ceiling_height_ft', 'label_bn' => 'ছাদের উচ্চতা (ফুট)', 'label_en' => 'Ceiling height (ft)', 'type' => 'number', 'filterable' => false],
        $securityGuard,
        $fireSafety,
    ],
];
