<?php

/**
 * Property categories and subcategories (SRS section 5).
 *
 * Icons are lucide-react component names. Each subcategory is
 * [slug, name_bn, name_en, icon].
 *
 * @return list<array{slug: string, name_bn: string, name_en: string, icon: string, subcategories: list<array{0: string, 1: string, 2: string, 3: string}>}>
 */
return [
    [
        'slug' => 'residential', 'name_bn' => 'আবাসিক', 'name_en' => 'Residential', 'icon' => 'House',
        'subcategories' => [
            ['flat-apartment', 'ফ্ল্যাট / অ্যাপার্টমেন্ট', 'Flat / Apartment', 'Building2'],
            ['full-house', 'পুরো বাড়ি', 'Full House', 'House'],
            ['single-room', 'সিঙ্গেল রুম', 'Single Room', 'DoorOpen'],
            ['sublet', 'সাবলেট', 'Sublet', 'DoorOpen'],
            ['bachelor-room', 'ব্যাচেলর রুম', 'Bachelor Room', 'BedSingle'],
            ['family-room', 'ফ্যামিলি রুম', 'Family Room', 'Users'],
            ['mess', 'মেস', 'Mess', 'UtensilsCrossed'],
            ['hostel', 'হোস্টেল', 'Hostel', 'BedDouble'],
        ],
    ],
    [
        'slug' => 'commercial', 'name_bn' => 'বাণিজ্যিক', 'name_en' => 'Commercial', 'icon' => 'Store',
        'subcategories' => [
            ['shop', 'দোকান', 'Shop', 'Store'],
            ['showroom', 'শোরুম', 'Showroom', 'Presentation'],
            ['retail-space', 'রিটেইল স্পেস', 'Retail Space', 'ShoppingBag'],
            ['restaurant-space', 'রেস্টুরেন্ট স্পেস', 'Restaurant Space', 'UtensilsCrossed'],
            ['shopping-space', 'শপিং স্পেস', 'Shopping Space', 'ShoppingBag'],
            ['commercial-building', 'বাণিজ্যিক ভবন', 'Commercial Building', 'Building'],
        ],
    ],
    [
        'slug' => 'office', 'name_bn' => 'অফিস', 'name_en' => 'Office', 'icon' => 'Briefcase',
        'subcategories' => [
            ['office-space', 'অফিস স্পেস', 'Office Space', 'Briefcase'],
            ['commercial-office', 'কমার্শিয়াল অফিস', 'Commercial Office', 'Building'],
            ['co-working-space', 'কো-ওয়ার্কিং স্পেস', 'Co-working Space', 'Laptop'],
        ],
    ],
    [
        'slug' => 'industrial', 'name_bn' => 'শিল্প', 'name_en' => 'Industrial', 'icon' => 'Factory',
        'subcategories' => [
            ['warehouse', 'ওয়্যারহাউস', 'Warehouse', 'Warehouse'],
            ['godown', 'গুদাম', 'Godown', 'Package'],
            ['factory-space', 'কারখানার জায়গা', 'Factory Space', 'Factory'],
            ['industrial-building', 'শিল্প ভবন', 'Industrial Building', 'Landmark'],
            ['storage-space', 'স্টোরেজ স্পেস', 'Storage Space', 'Boxes'],
        ],
    ],
];
