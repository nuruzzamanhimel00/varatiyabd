<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f8fafc">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- Hind Siliguri carries Bangla + Latin glyphs (the old Instrument Sans has no Bangla). --}}
        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link rel="stylesheet" href="https://fonts.bunny.net/css?family=hind-siliguri:400,500,600,700&amp;display=swap">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @unless (isset($page['props']['seo']))
        {{-- Private/utility pages: kept outside the Inertia head slot so SSR cannot drop it. Seo.tsx removes it on public pages. --}}
        <meta id="seo-default-robots" name="robots" content="noindex,nofollow">
        @endunless
        <x-inertia::head>
            @include('seo.head', ['page' => $page])
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
