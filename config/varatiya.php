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
    | Search
    |--------------------------------------------------------------------------
    | Radius options, the default radius and the map centre are admin settings:
    | see App\Services\Map\MapSettings.
    */
    'search' => [
        'per_page' => 12,
    ],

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

    /*
    |--------------------------------------------------------------------------
    | Map tile providers
    |--------------------------------------------------------------------------
    | `tile_url` (raster) draws the location pickers, the listing mini map and the "standard" style.
    | The public OpenStreetMap tile server is for development only: production needs an
    | OSM-compatible tile provider (SRS 7.9), set MAP_TILE_URL.
    |
    | `vector` holds MapLibre style URLs for the map search page (OpenFreeMap: free, no key).
    |
    | The satellite style stays hidden until MAP_SATELLITE_KEY is set. Browsers see that key, so
    | restrict it to this site's domain and to basemaps. `{key}` in the URL is replaced by it.
    |
    | `extra_origins`: more hosts for the Content-Security-Policy (comma separated), needed only
    | when a custom style loads its tiles, fonts or icons from another host than the style itself.
    */
    'map' => [
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'),
        'vector' => [
            'street' => env('MAP_STYLE_STREET_URL', 'https://tiles.openfreemap.org/styles/liberty'),
            'light' => env('MAP_STYLE_LIGHT_URL', 'https://tiles.openfreemap.org/styles/positron'),
            'dark' => env('MAP_STYLE_DARK_URL', 'https://tiles.openfreemap.org/styles/dark'),
        ],
        'satellite' => [
            'key' => env('MAP_SATELLITE_KEY'),
            'url' => env('MAP_SATELLITE_URL', 'https://ibasemaps-api.arcgis.com/arcgis/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}?token={key}'),
            'attribution' => env('MAP_SATELLITE_ATTRIBUTION', 'Powered by <a href="https://www.esri.com">Esri</a> | Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community'),
        ],
        // Places (OpenMapTiles schema) for map styles that do not carry them, such as the raster one.
        'poi_tiles' => env('MAP_POI_TILES_URL', 'https://tiles.openfreemap.org/planet'),
        'extra_origins' => env('MAP_CSP_ORIGINS', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Address search
    |--------------------------------------------------------------------------
    | Photon server (OpenStreetMap data, no key) behind the search box of the map page. The public
    | one asks for fair use and gives no guarantee: run your own for real traffic. An empty URL
    | switches road and address results off; own places and areas keep working. `max_per_minute`
    | limits what this whole site asks of it.
    */
    'geocoding' => [
        'url' => env('GEOCODING_URL', 'https://photon.komoot.io/api/'),
        'timeout' => 5,
        'cache_hours' => 24,
        'max_per_minute' => (int) env('GEOCODING_MAX_PER_MINUTE', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Directions
    |--------------------------------------------------------------------------
    | OSRM server (OpenStreetMap data, no key). `{profile}` becomes the profile of the travel mode.
    | The public one is a community server without any guarantee: run your own for real traffic.
    | An empty URL switches directions off. `max_per_minute` limits what this whole site asks of it.
    */
    'routing' => [
        'url' => env('ROUTING_URL', 'https://routing.openstreetmap.de/routed-{profile}/route/v1/driving'),
        'timeout' => 8,
        'cache_minutes' => 10,
        'max_per_minute' => (int) env('ROUTING_MAX_PER_MINUTE', 60),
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
