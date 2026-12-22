<?php

return [

    'attributes' => [
        'name_bn' => 'বাংলা নাম',
        'name_en' => 'ইংরেজি নাম',
        'slug' => 'স্লাগ',
        'icon' => 'আইকন',
        'key' => 'কী',
        'label_bn' => 'বাংলা লেবেল',
        'label_en' => 'ইংরেজি লেবেল',
        'type' => 'ফিল্ডের ধরন',
        'options' => 'অপশন',
        'latitude' => 'অক্ষাংশ',
        'longitude' => 'দ্রাঘিমাংশ',
        'city_id' => 'শহর',
        'parent_id' => 'অভিভাবক এলাকা',
        'direction' => 'দিক',
        'is_active' => 'অবস্থা',
    ],

    'validation' => [
        'duplicate_option' => 'প্রতিটি অপশনের মান আলাদা হতে হবে।',
        'invalid_level' => 'এলাকার স্তরটি চেনা যায়নি।',
        'city_other_district' => 'নির্বাচিত শহরটি অন্য জেলার অন্তর্গত।',
    ],

    'blockers' => [
        'subcategories' => 'এর অধীনে উপ-বিভাগ আছে',
        'properties' => 'বিজ্ঞাপনে এটি ব্যবহার করা হয়েছে',
        'attribute_values' => 'এর ফিল্ডগুলোর মান বিজ্ঞাপনে সংরক্ষিত আছে',
        'districts' => 'এর অধীনে জেলা আছে',
        'cities' => 'এর অধীনে শহর আছে',
        'upazilas' => 'এর অধীনে থানা/উপজেলা আছে',
        'areas' => 'এর অধীনে এলাকা আছে',
    ],

    'flash' => [
        'category_created' => 'বিভাগ তৈরি হয়েছে।',
        'category_updated' => 'বিভাগ হালনাগাদ হয়েছে।',
        'category_deleted' => 'বিভাগ মুছে ফেলা হয়েছে।',
        'category_activated' => 'বিভাগ সক্রিয় করা হয়েছে।',
        'category_deactivated' => 'বিভাগ নিষ্ক্রিয় করা হয়েছে।',
        'category_in_use' => 'এই বিভাগটি মোছা যাবে না, কারণ :reasons। বরং নিষ্ক্রিয় করুন।',
        'subcategory_created' => 'উপ-বিভাগ তৈরি হয়েছে।',
        'subcategory_updated' => 'উপ-বিভাগ হালনাগাদ হয়েছে।',
        'subcategory_deleted' => 'উপ-বিভাগ মুছে ফেলা হয়েছে।',
        'subcategory_activated' => 'উপ-বিভাগ সক্রিয় করা হয়েছে।',
        'subcategory_deactivated' => 'উপ-বিভাগ নিষ্ক্রিয় করা হয়েছে।',
        'subcategory_has_attributes' => 'এই উপ-বিভাগটি মোছা যাবে না, কারণ কিছু বৈশিষ্ট্য শুধু এটির জন্য নির্ধারিত। আগে সেই বৈশিষ্ট্যগুলো বদলান।',
        'subcategory_in_use' => 'এই উপ-বিভাগটি মোছা যাবে না, কারণ বিজ্ঞাপনে এটি ব্যবহার করা হয়েছে। বরং নিষ্ক্রিয় করুন।',
        'attribute_created' => 'ফিল্ড তৈরি হয়েছে।',
        'attribute_updated' => 'ফিল্ড হালনাগাদ হয়েছে।',
        'attribute_deleted' => 'ফিল্ড মুছে ফেলা হয়েছে।',
        'attribute_activated' => 'ফিল্ড সক্রিয় করা হয়েছে।',
        'attribute_deactivated' => 'ফিল্ড নিষ্ক্রিয় করা হয়েছে।',
        'attribute_in_use' => 'এই ফিল্ডটি মোছা যাবে না, কারণ বিজ্ঞাপনে এর মান সংরক্ষিত আছে। বরং নিষ্ক্রিয় করুন।',
        'location_created' => 'এলাকা যোগ হয়েছে।',
        'location_updated' => 'এলাকা হালনাগাদ হয়েছে।',
        'location_deleted' => 'এলাকা মুছে ফেলা হয়েছে।',
        'location_activated' => 'এলাকা সক্রিয় করা হয়েছে।',
        'location_deactivated' => 'এলাকা নিষ্ক্রিয় করা হয়েছে।',
        'location_in_use' => 'এই এলাকাটি মোছা যাবে না, কারণ :reasons। বরং নিষ্ক্রিয় করুন।',
    ],

];
