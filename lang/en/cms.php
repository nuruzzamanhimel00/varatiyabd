<?php

return [

    'attributes' => [
        'title_bn' => 'title (Bangla)',
        'title_en' => 'title (English)',
        'lead_bn' => 'introduction (Bangla)',
        'lead_en' => 'introduction (English)',
        'content_bn' => 'content (Bangla)',
        'content_en' => 'content (English)',
        'seo_title_bn' => 'search title (Bangla)',
        'seo_title_en' => 'search title (English)',
        'seo_description_bn' => 'search description (Bangla)',
        'seo_description_en' => 'search description (English)',
        'slug' => 'address (slug)',
        'kind' => 'page type',
        'publication' => 'publishing option',
        'published_at' => 'publish date and time',
        'sort_order' => 'footer order',
        'show_in_footer' => 'show in footer',
        'is_legal_draft' => 'draft notice',
        'lang_bn' => 'Bangla',
        'lang_en' => 'English',
        'section_heading' => 'section heading',
        'section_paragraphs' => 'section paragraphs',
        'section_items' => 'bullet item',
        'section_steps' => 'step',
        'faq_question' => 'question',
        'faq_answer' => 'answer',
        'og_image' => 'sharing image',
    ],

    'validation' => [
        'slug_format' => 'The address may only use lowercase English letters, digits and single hyphens, for example "our-team".',
        'slug_taken' => 'A page with this address already exists.',
        'slug_reserved' => 'This address is reserved. Please choose another.',
        'slug_not_builtin' => 'This is not a built-in page that can be customised.',
        'schedule_required' => 'Choose the date and time to publish this page.',
        'schedule_format' => 'The publish date and time is not valid.',
        'schedule_future' => 'The scheduled time must be in the future.',
        'content_required' => 'Add an introduction or at least one section in Bangla before publishing.',
    ],

    'flash' => [
        'created' => 'The page was created.',
        'updated' => 'The page was saved.',
        'published' => 'The page is now live.',
        'unpublished' => 'The page was unpublished.',
        'deleted' => 'The page was deleted.',
        'reset' => 'The page now shows its default text again.',
        'image_saved' => 'The sharing image was saved.',
        'image_removed' => 'The sharing image was removed.',
    ],

    'image' => [
        'unreadable' => 'This image could not be read. Please upload a JPG, PNG or WebP photo.',
    ],

];
