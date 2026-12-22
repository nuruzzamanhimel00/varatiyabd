<?php

/**
 * Curated cities, thanas/upazilas and popular areas.
 *
 * PLACEHOLDER DATA: only Dhaka, Chattogram and Khulna districts are covered and
 * the thana/area lists and coordinates are approximate. Verify against official
 * sources before launch (launch blocker).
 *
 * Keyed by district slug. Shapes:
 *  - cities:   [slug, name_bn, name_en, latitude, longitude]
 *  - upazilas: [slug, name_bn, name_en, city slug or null, areas]
 *  - areas:    [slug, name_bn, name_en, latitude|null, longitude|null]
 *
 * @return array<string, array{cities: list<array<int, mixed>>, upazilas: list<array<int, mixed>>}>
 */
return [
    'dhaka' => [
        'cities' => [
            ['dhaka', 'ঢাকা', 'Dhaka', 23.8103, 90.4125],
        ],
        'upazilas' => [
            ['adabor', 'আদাবর', 'Adabor', 'dhaka', []],
            ['badda', 'বাড্ডা', 'Badda', 'dhaka', [
                ['middle-badda', 'মধ্য বাড্ডা', 'Middle Badda', 23.7818, 90.4265],
                ['merul-badda', 'মেরুল বাড্ডা', 'Merul Badda', 23.7855, 90.4262],
                ['uttar-badda', 'উত্তর বাড্ডা', 'Uttar Badda', 23.7893, 90.4259],
                ['satarkul', 'সাতারকুল', 'Satarkul', null, null],
            ]],
            ['banani', 'বনানী', 'Banani', 'dhaka', [
                ['banani', 'বনানী', 'Banani', 23.7937, 90.4066],
                ['banani-dohs', 'বনানী ডিওএইচএস', 'Banani DOHS', 23.7973, 90.4000],
                ['kakoli', 'কাকলী', 'Kakoli', 23.7899, 90.3987],
            ]],
            ['cantonment', 'ক্যান্টনমেন্ট', 'Cantonment', 'dhaka', []],
            ['dakshinkhan', 'দক্ষিণখান', 'Dakshinkhan', 'dhaka', []],
            ['demra', 'ডেমরা', 'Demra', 'dhaka', []],
            ['dhanmondi', 'ধানমন্ডি', 'Dhanmondi', 'dhaka', [
                ['dhanmondi-residential-area', 'ধানমন্ডি আবাসিক এলাকা', 'Dhanmondi R/A', 23.7461, 90.3742],
                ['zigatola', 'জিগাতলা', 'Zigatola', 23.7388, 90.3685],
                ['shankar', 'শংকর', 'Shankar', 23.7529, 90.3678],
                ['rayer-bazar', 'রায়েরবাজার', 'Rayer Bazar', null, null],
            ]],
            ['gulshan', 'গুলশান', 'Gulshan', 'dhaka', [
                ['gulshan-1', 'গুলশান ১', 'Gulshan 1', 23.7806, 90.4163],
                ['gulshan-2', 'গুলশান ২', 'Gulshan 2', 23.7942, 90.4144],
                ['baridhara', 'বারিধারা', 'Baridhara', 23.7977, 90.4234],
                ['niketan', 'নিকেতন', 'Niketan', 23.7717, 90.4150],
                ['shahjadpur', 'শাহজাদপুর', 'Shahjadpur', null, null],
            ]],
            ['hazaribagh', 'হাজারীবাগ', 'Hazaribagh', 'dhaka', []],
            ['jatrabari', 'যাত্রাবাড়ী', 'Jatrabari', 'dhaka', [
                ['sayedabad', 'সায়েদাবাদ', 'Sayedabad', null, null],
                ['konapara', 'কোনাপাড়া', 'Konapara', null, null],
            ]],
            ['kafrul', 'কাফরুল', 'Kafrul', 'dhaka', [
                ['shewrapara', 'শেওড়াপাড়া', 'Shewrapara', 23.7900, 90.3730],
                ['kazipara', 'কাজীপাড়া', 'Kazipara', 23.7950, 90.3720],
            ]],
            ['kalabagan', 'কলাবাগান', 'Kalabagan', 'dhaka', []],
            ['khilgaon', 'খিলগাঁও', 'Khilgaon', 'dhaka', [
                ['taltola', 'তালতলা', 'Taltola', null, null],
            ]],
            ['khilkhet', 'খিলক্ষেত', 'Khilkhet', 'dhaka', []],
            ['lalbagh', 'লালবাগ', 'Lalbagh', 'dhaka', []],
            ['mirpur', 'মিরপুর', 'Mirpur', 'dhaka', [
                ['mirpur-1', 'মিরপুর ১', 'Mirpur 1', 23.7956, 90.3537],
                ['mirpur-2', 'মিরপুর ২', 'Mirpur 2', 23.8051, 90.3646],
                ['mirpur-6', 'মিরপুর ৬', 'Mirpur 6', 23.8190, 90.3640],
                ['mirpur-10', 'মিরপুর ১০', 'Mirpur 10', 23.8069, 90.3687],
                ['mirpur-11', 'মিরপুর ১১', 'Mirpur 11', 23.8200, 90.3650],
                ['mirpur-12', 'মিরপুর ১২', 'Mirpur 12', 23.8280, 90.3640],
                ['mirpur-14', 'মিরপুর ১৪', 'Mirpur 14', 23.7970, 90.3860],
                ['technical', 'টেকনিক্যাল', 'Technical', 23.7830, 90.3510],
            ]],
            ['mohammadpur', 'মোহাম্মদপুর', 'Mohammadpur', 'dhaka', [
                ['tajmahal-road', 'তাজমহল রোড', 'Tajmahal Road', 23.7599, 90.3626],
                ['shyamoli', 'শ্যামলী', 'Shyamoli', 23.7745, 90.3655],
                ['lalmatia', 'লালমাটিয়া', 'Lalmatia', 23.7550, 90.3680],
                ['katasur', 'কাটাসুর', 'Katasur', null, null],
                ['japan-garden-city', 'জাপান গার্ডেন সিটি', 'Japan Garden City', null, null],
            ]],
            ['motijheel', 'মতিঝিল', 'Motijheel', 'dhaka', [
                ['dilkusha', 'দিলকুশা', 'Dilkusha', 23.7330, 90.4172],
                ['arambagh', 'আরামবাগ', 'Arambagh', null, null],
                ['fakirapool', 'ফকিরাপুল', 'Fakirapool', null, null],
            ]],
            ['mugda', 'মুগদা', 'Mugda', 'dhaka', []],
            ['new-market', 'নিউমার্কেট', 'New Market', 'dhaka', []],
            ['pallabi', 'পল্লবী', 'Pallabi', 'dhaka', [
                ['rupnagar', 'রূপনগর', 'Rupnagar', null, null],
            ]],
            ['paltan', 'পল্টন', 'Paltan', 'dhaka', []],
            ['ramna', 'রমনা', 'Ramna', 'dhaka', [
                ['eskaton', 'ইস্কাটন', 'Eskaton', null, null],
                ['siddheshwari', 'সিদ্ধেশ্বরী', 'Siddheshwari', null, null],
                ['shantinagar', 'শান্তিনগর', 'Shantinagar', null, null],
                ['bailey-road', 'বেইলি রোড', 'Bailey Road', null, null],
            ]],
            ['rampura', 'রামপুরা', 'Rampura', 'dhaka', [
                ['banasree', 'বনশ্রী', 'Banasree', 23.7620, 90.4290],
                ['west-rampura', 'পশ্চিম রামপুরা', 'West Rampura', null, null],
                ['east-rampura', 'পূর্ব রামপুরা', 'East Rampura', null, null],
            ]],
            ['sabujbagh', 'সবুজবাগ', 'Sabujbagh', 'dhaka', []],
            ['shahbagh', 'শাহবাগ', 'Shahbagh', 'dhaka', []],
            ['sutrapur', 'সূত্রাপুর', 'Sutrapur', 'dhaka', []],
            ['tejgaon', 'তেজগাঁও', 'Tejgaon', 'dhaka', [
                ['farmgate', 'ফার্মগেট', 'Farmgate', 23.7561, 90.3872],
                ['kawran-bazar', 'কারওয়ান বাজার', 'Kawran Bazar', 23.7512, 90.3930],
                ['nakhalpara', 'নাখালপাড়া', 'Nakhalpara', null, null],
            ]],
            ['turag', 'তুরাগ', 'Turag', 'dhaka', []],
            ['uttara', 'উত্তরা', 'Uttara', 'dhaka', [
                ['uttara-sector-3', 'উত্তরা সেক্টর ৩', 'Uttara Sector 3', 23.8667, 90.3992],
                ['uttara-sector-4', 'উত্তরা সেক্টর ৪', 'Uttara Sector 4', 23.8683, 90.3950],
                ['uttara-sector-6', 'উত্তরা সেক্টর ৬', 'Uttara Sector 6', 23.8700, 90.4030],
                ['uttara-sector-7', 'উত্তরা সেক্টর ৭', 'Uttara Sector 7', 23.8759, 90.3795],
                ['uttara-sector-10', 'উত্তরা সেক্টর ১০', 'Uttara Sector 10', 23.8720, 90.3880],
                ['uttara-sector-11', 'উত্তরা সেক্টর ১১', 'Uttara Sector 11', 23.8780, 90.3850],
                ['uttara-sector-12', 'উত্তরা সেক্টর ১২', 'Uttara Sector 12', 23.8830, 90.3830],
                ['uttara-sector-13', 'উত্তরা সেক্টর ১৩', 'Uttara Sector 13', 23.8800, 90.3980],
                ['uttara-sector-14', 'উত্তরা সেক্টর ১৪', 'Uttara Sector 14', 23.8890, 90.3910],
                ['azampur', 'আজমপুর', 'Azampur', 23.8610, 90.4000],
                ['abdullahpur', 'আব্দুল্লাহপুর', 'Abdullahpur', 23.8800, 90.4020],
                ['diabari', 'দিয়াবাড়ী', 'Diabari', null, null],
            ]],
            ['uttar-khan', 'উত্তরখান', 'Uttar Khan', 'dhaka', []],
            ['vatara', 'ভাটারা', 'Vatara', 'dhaka', [
                ['bashundhara-residential-area', 'বসুন্ধরা আবাসিক এলাকা', 'Bashundhara R/A', 23.8193, 90.4526],
                ['nadda', 'নদ্দা', 'Nadda', 23.7968, 90.4260],
                ['jamuna-future-park', 'যমুনা ফিউচার পার্ক', 'Jamuna Future Park', 23.8130, 90.4240],
            ]],
            ['wari', 'ওয়ারী', 'Wari', 'dhaka', []],
            ['ashulia', 'আশুলিয়া', 'Ashulia', null, []],
            ['dhamrai', 'ধামরাই', 'Dhamrai', null, []],
            ['dohar', 'দোহার', 'Dohar', null, []],
            ['keraniganj', 'কেরানীগঞ্জ', 'Keraniganj', null, []],
            ['nawabganj', 'নবাবগঞ্জ', 'Nawabganj', null, []],
            ['savar', 'সাভার', 'Savar', null, []],
        ],
    ],

    'chattogram' => [
        'cities' => [
            ['chattogram', 'চট্টগ্রাম', 'Chattogram', 22.3569, 91.7832],
        ],
        'upazilas' => [
            ['akbar-shah', 'আকবর শাহ', 'Akbar Shah', 'chattogram', []],
            ['bakalia', 'বাকলিয়া', 'Bakalia', 'chattogram', []],
            ['bandar', 'বন্দর', 'Bandar', 'chattogram', []],
            ['bayezid-bostami', 'বায়েজিদ বোস্তামী', 'Bayezid Bostami', 'chattogram', [
                ['oxygen', 'অক্সিজেন', 'Oxygen', 22.3830, 91.8200],
            ]],
            ['chandgaon', 'চান্দগাঁও', 'Chandgaon', 'chattogram', [
                ['bahaddarhat', 'বহদ্দারহাট', 'Bahaddarhat', 22.3720, 91.8420],
            ]],
            ['chawkbazar', 'চকবাজার', 'Chawkbazar', 'chattogram', []],
            ['double-mooring', 'ডবলমুরিং', 'Double Mooring', 'chattogram', [
                ['agrabad', 'আগ্রাবাদ', 'Agrabad', 22.3270, 91.8100],
            ]],
            ['halishahar', 'হালিশহর', 'Halishahar', 'chattogram', []],
            ['khulshi', 'খুলশী', 'Khulshi', 'chattogram', [
                ['nasirabad', 'নাসিরাবাদ', 'Nasirabad', 22.3600, 91.8230],
                ['two-no-gate', '২ নম্বর গেট', '2 No Gate', 22.3640, 91.8190],
            ]],
            ['kotwali', 'কোতোয়ালী', 'Kotwali', 'chattogram', []],
            ['pahartali', 'পাহাড়তলী', 'Pahartali', 'chattogram', []],
            ['panchlaish', 'পাঁচলাইশ', 'Panchlaish', 'chattogram', [
                ['gec-circle', 'জিইসি মোড়', 'GEC Circle', 22.3590, 91.8210],
            ]],
            ['patenga', 'পতেঙ্গা', 'Patenga', 'chattogram', []],
            ['sadarghat', 'সদরঘাট', 'Sadarghat', 'chattogram', []],
            ['anwara', 'আনোয়ারা', 'Anwara', null, []],
            ['banshkhali', 'বাঁশখালী', 'Banshkhali', null, []],
            ['boalkhali', 'বোয়ালখালী', 'Boalkhali', null, []],
            ['chandanaish', 'চন্দনাইশ', 'Chandanaish', null, []],
            ['fatikchhari', 'ফটিকছড়ি', 'Fatikchhari', null, []],
            ['hathazari', 'হাটহাজারী', 'Hathazari', null, []],
            ['lohagara', 'লোহাগাড়া', 'Lohagara', null, []],
            ['mirsharai', 'মীরসরাই', 'Mirsharai', null, []],
            ['patiya', 'পটিয়া', 'Patiya', null, []],
            ['rangunia', 'রাঙ্গুনিয়া', 'Rangunia', null, []],
            ['raozan', 'রাউজান', 'Raozan', null, []],
            ['sandwip', 'সন্দ্বীপ', 'Sandwip', null, []],
            ['satkania', 'সাতকানিয়া', 'Satkania', null, []],
            ['sitakunda', 'সীতাকুণ্ড', 'Sitakunda', null, []],
        ],
    ],

    'khulna' => [
        'cities' => [
            ['khulna', 'খুলনা', 'Khulna', 22.8456, 89.5403],
        ],
        'upazilas' => [
            ['aranghata', 'আড়ংঘাটা', 'Aranghata', 'khulna', []],
            ['daulatpur', 'দৌলতপুর', 'Daulatpur', 'khulna', []],
            ['harintana', 'হরিণটানা', 'Harintana', 'khulna', []],
            ['khalishpur', 'খালিশপুর', 'Khalishpur', 'khulna', [
                ['fulbarigate', 'ফুলবাড়ী গেট', 'Fulbarigate', null, null],
            ]],
            ['khan-jahan-ali', 'খানজাহান আলী', 'Khan Jahan Ali', 'khulna', []],
            ['khulna-sadar', 'খুলনা সদর', 'Khulna Sadar', 'khulna', [
                ['nirala-residential-area', 'নিরালা আবাসিক এলাকা', 'Nirala R/A', 22.8260, 89.5560],
                ['shibbari', 'শিববাড়ী', 'Shibbari', 22.8200, 89.5500],
            ]],
            ['labanchara', 'লবণচরা', 'Labanchara', 'khulna', []],
            ['sonadanga', 'সোনাডাঙ্গা', 'Sonadanga', 'khulna', [
                ['boyra', 'বয়রা', 'Boyra', 22.8120, 89.5590],
            ]],
            ['batiaghata', 'বটিয়াঘাটা', 'Batiaghata', null, []],
            ['dacope', 'দাকোপ', 'Dacope', null, []],
            ['dighalia', 'দিঘলিয়া', 'Dighalia', null, []],
            ['dumuria', 'ডুমুরিয়া', 'Dumuria', null, []],
            ['koyra', 'কয়রা', 'Koyra', null, []],
            ['paikgachha', 'পাইকগাছা', 'Paikgachha', null, []],
            ['phultala', 'ফুলতলা', 'Phultala', null, []],
            ['rupsha', 'রূপসা', 'Rupsha', null, []],
            ['terokhada', 'তেরখাদা', 'Terokhada', null, []],
        ],
    ],
];
