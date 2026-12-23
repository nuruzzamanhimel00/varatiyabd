<?php

/*
|--------------------------------------------------------------------------
| Email templates, preferences and log (SRS 14)
|--------------------------------------------------------------------------
| Server messages. Page copy lives in resources/js/i18n/modules/email.{bn,en}.json.
*/

return [

    'template' => [
        'saved' => 'ইমেইল টেমপ্লেট সংরক্ষণ করা হয়েছে।',
        'reset' => 'ইমেইলটি এখন আবার ডিফল্ট লেখা ব্যবহার করবে।',
    ],

    'preferences' => [
        'saved' => 'আপনার ইমেইল পছন্দ সংরক্ষণ করা হয়েছে।',
    ],

    'validation' => [
        'no_html' => 'শুধু সাধারণ লেখা ব্যবহার করুন। HTML ট্যাগ দেওয়া যাবে না।',
        'unknown_placeholder' => 'এই ইমেইলে এই প্লেসহোল্ডারগুলো ব্যবহার করা যায় না: :placeholders।',
    ],

    'attributes' => [
        'subject_bn' => 'বিষয় (বাংলা)',
        'subject_en' => 'বিষয় (ইংরেজি)',
        'body_bn' => 'বার্তা (বাংলা)',
        'body_en' => 'বার্তা (ইংরেজি)',
    ],

];
