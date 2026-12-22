{{--
    Server-rendered SEO head. Mirrors resources/js/components/discovery/Seo.tsx
    tag for tag (same `data-inertia` keys), so crawlers that do not run
    JavaScript still get title, description, canonical, hreflang and Open Graph
    tags, and the client replaces them in place instead of duplicating them.
    A page without a `seo` prop is private and gets `noindex,nofollow`.
--}}
@php
    $seo = is_array($page['props']['seo'] ?? null) ? $page['props']['seo'] : null;
@endphp
@if ($seo)
<title data-inertia="">{{ $seo['title'] }} - {{ config('app.name', 'Laravel') }}</title>
<meta data-inertia="description" name="description" content="{{ $seo['description'] }}">
<meta data-inertia="robots" name="robots" content="{{ $seo['robots'] }}">
<link data-inertia="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
@foreach ($seo['alternates'] ?? [] as $alternate)
<link data-inertia="alternate-{{ $alternate['hreflang'] }}" rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}">
@endforeach
<meta data-inertia="og:type" property="og:type" content="{{ ($seo['type'] ?? 'website') === 'article' ? 'article' : 'website' }}">
<meta data-inertia="og:title" property="og:title" content="{{ $seo['title'] }}">
<meta data-inertia="og:description" property="og:description" content="{{ $seo['description'] }}">
<meta data-inertia="og:url" property="og:url" content="{{ $seo['canonical'] }}">
<meta data-inertia="og:site_name" property="og:site_name" content="{{ $seo['site_name'] ?? config('app.name') }}">
<meta data-inertia="og:locale" property="og:locale" content="{{ $seo['og_locale'] ?? 'bn_BD' }}">
@foreach ($seo['og_locale_alternates'] ?? [] as $index => $code)
<meta data-inertia="og:locale:alternate-{{ $index }}" property="og:locale:alternate" content="{{ $code }}">
@endforeach
@if (! empty($seo['image']))
<meta data-inertia="og:image" property="og:image" content="{{ $seo['image'] }}">
<meta data-inertia="twitter:image" name="twitter:image" content="{{ $seo['image'] }}">
@endif
<meta data-inertia="twitter:card" name="twitter:card" content="{{ ! empty($seo['image']) ? 'summary_large_image' : 'summary' }}">
<meta data-inertia="twitter:title" name="twitter:title" content="{{ $seo['title'] }}">
<meta data-inertia="twitter:description" name="twitter:description" content="{{ $seo['description'] }}">
@if (! empty($seo['json_ld']))
<script data-inertia="json-ld" type="application/ld+json">{!! json_encode($seo['json_ld'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endif
@else
<title>{{ config('app.name', 'Laravel') }}</title>
<meta id="seo-default-robots" name="robots" content="noindex,nofollow">
@endif
