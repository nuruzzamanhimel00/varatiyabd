<?php

/*
|--------------------------------------------------------------------------
| Admin settings (SRS 34)
|--------------------------------------------------------------------------
| Server messages. Page copy lives in resources/js/i18n/modules/settings.{bn,en}.json.
| `attributes` are the field names used inside validation messages.
*/

return [

    'saved' => 'Settings saved.',

    'maintenance_default' => 'The site is down for maintenance. Please check back shortly.',

    'attributes' => [
        'general' => [
            'contact_email' => 'contact email',
            'phone_number' => 'contact phone number',
            'whatsapp' => 'WhatsApp number',
            'tagline_bn' => 'tagline (Bangla)',
            'tagline_en' => 'tagline (English)',
        ],
        'seo' => [
            'meta_description_bn' => 'meta description (Bangla)',
            'meta_description_en' => 'meta description (English)',
            'og_default_image_url' => 'default share image link',
        ],
        'social' => [
            'facebook_url' => 'Facebook link',
            'youtube_url' => 'YouTube link',
            'instagram_url' => 'Instagram link',
            'x_url' => 'X (Twitter) link',
            'linkedin_url' => 'LinkedIn link',
        ],
        'email' => [
            'from_name' => 'sender name',
            'from_address' => 'sender email address',
            'reply_to' => 'reply-to address',
        ],
        'maintenance' => [
            'enabled' => 'maintenance mode',
            'message_bn' => 'maintenance message (Bangla)',
            'message_en' => 'maintenance message (English)',
        ],
    ],

];
