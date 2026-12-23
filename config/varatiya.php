<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Locales
    |--------------------------------------------------------------------------
    | Bangla is the default and lives at the URL root; English lives under /en.
    */
    'locales' => ['bn', 'en'],
    'default_locale' => 'bn',
    'locale_prefixes' => ['en'],

    'currency' => [
        'code' => 'BDT',
        'symbol' => '৳',
    ],

    /*
    |--------------------------------------------------------------------------
    | Location search (SRS 7.4)
    |--------------------------------------------------------------------------
    */
    'search' => [
        'radius_options' => [1, 3, 5, 10, 15, 20, 30],
        'default_radius' => 10,
        'per_page' => 12,
    ],

    /*
    |--------------------------------------------------------------------------
    | Map
    |--------------------------------------------------------------------------
    | The public OpenStreetMap tile server is for development only. Production
    | needs an OSM-compatible tile provider (SRS 7.9): set MAP_TILE_URL.
    */
    /*
     | Reverse proxies whose X-Forwarded-* headers are trusted (comma separated IPs/CIDRs, or `*`).
     | Required in production behind nginx/Cloudflare so rate limits and audit logs see client IPs.
     */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
     | Extra Host header values accepted in production, in addition to APP_URL and its subdomains
     | (comma separated, regex fragments allowed). Not enforced in the local environment or tests.
     */
    'trusted_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', ''))))),

    /*
     | Content-Security-Policy mode: `off`, `report-only` (default; logs violations in the browser
     | console without blocking) or `enforce`. Move to `enforce` only after a clean report-only run.
     */
    'csp_mode' => env('CSP_MODE', 'report-only'),

    /*
     | DemoSeeder only (local/staging). Caps photos per demo listing; the test suite lowers it to stay fast.
     */
    'demo' => [
        'max_images_per_listing' => (int) env('DEMO_MAX_IMAGES', 99),
    ],

    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        'center' => [23.8103, 90.4125],
        'zoom' => 11,
    ],

    /*
    |--------------------------------------------------------------------------
    | Property listings (SRS 6)
    |--------------------------------------------------------------------------
    */
    'listing' => [
        'expiry_days' => 60,
        'expiry_reminder_days' => 7,

        // Owner-deleted (archived and soft-deleted) listings are kept this many days, then purged
        // with their photos by the scheduled `properties:purge-archived` command.
        'archive_retention_days' => (int) env('LISTING_ARCHIVE_RETENTION_DAYS', 90),

        // Editing any of these on an approved listing sends it back to review.
        'reapproval_fields' => [
            'title',
            'category_id',
            'subcategory_id',
            'monthly_rent',
            'size_sqft',
            'description',
            'division_id',
            'district_id',
            'city_id',
            'upazila_id',
            'area_id',
            'latitude',
            'longitude',
            'road_address',
            'full_address',
            'contact_phone',
            'whatsapp_number',
        ],
    ],

    'uploads' => [
        'disk' => env('UPLOADS_DISK', 'public'),
        'images' => [
            'max_count' => 15,
            'max_kb' => 5120,
            'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
            'quality' => 82,
            'thumb_width' => 480,
            'max_width' => 1600,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limits
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'inquiries_per_hour' => 5,
        'inquiries_per_property_per_day' => 1,
        'reports_per_day' => 10,
    ],

];
