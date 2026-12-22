# Inertia SSR evaluation (SRS 21.1)

Status: **not enabled**. Verified on 2026-12-22 against `inertiajs/inertia-laravel` 3.x and `@inertiajs/react|vite` 3.12.0 in this repo.

## What already works without SSR

Every public page gets its SEO head in the **server HTML**: `resources/views/seo/head.blade.php` renders title, description, robots, canonical, hreflang, Open Graph, Twitter tags and JSON-LD from the page's `seo` prop, using the same `data-inertia` keys as the `Seo` React component (no duplicates after hydration). Pages without a `seo` prop get `noindex,nofollow`. What crawlers that do not run JavaScript still miss is the **body**: headings, listing text, prices and internal links (an empty `<div id="app">`).

## Findings (tested, not guessed)

- `vite.config.ts` already contains `inertia()` from `@inertiajs/vite`; it auto-detects `resources/js/app.tsx` as the SSR entry. `package.json` already has `build:ssr` (`vp build && vp build --ssr`). **No config or dependency change is needed.**
- `npm run build:ssr` succeeds (about 10 s) and writes `bootstrap/ssr/app.js` (git-ignored; `BundleDetector` finds it).
- `node bootstrap/ssr/app.js` listens on `127.0.0.1:13714` (`/health`, `/render`). POSTing real page objects for home, list, details, map-search, a static page, the FAQ and login all returned 200 with full markup (listing title and h1 present, one `<img>`). **No `window` errors**: the Leaflet maps are lazy-loaded behind `useIsClient`, and `BaseMap` is only imported client-side.
- With the SSR process up, Laravel returned the page with the `<h1>` in the HTML and a single canonical tag (the SSR head replaces the Blade fallback slot of `<x-inertia::head>`).
- If the SSR server is down or errors, Inertia falls back to client rendering and fires `SsrRenderFailed`; the site does not break. Without a bundle file, Laravel skips SSR entirely (`inertia.ssr.ensure_bundle_exists`).
- In development, `npm run dev` already does SSR through Vite (`/__inertia_ssr`) because `config/inertia.php` has `'enabled' => true`; failures there only log.

## Cost and risk

- A **Node process in production** (local Node here is 22.17), supervised (Supervisor/systemd/Forge daemon/Cloud SSR toggle), restarted on every deploy (`php artisan inertia:stop-ssr --graceful`, then the supervisor restarts it).
- Extra latency per first load (one local HTTP call), more memory, and a second thing that can fail.
- Hydration mismatches are possible wherever markup depends on the browser (dates, `Math.random`, `window`). Needs a Playwright pass with the console open (Wave 3).
- Shared hosting without Node cannot run it.

## Recommendation

**Defer until the first production host is known; enable before public launch if the host can run Node** (VPS, Forge, Laravel Cloud). The head tags, sitemap, hreflang and canonicals already cover indexing basics, and Google renders JavaScript, but Bing/social previews/AI crawlers and slow phones benefit from real HTML. If the host cannot run Node, ship without SSR.

## Exact steps to enable

1. Production env: `APP_NAME=VaratiyaBD` and `VITE_APP_NAME="${APP_NAME}"` before building (the SSR title suffix uses `VITE_APP_NAME`; it is "Laravel" otherwise).
2. `config/inertia.php` (lead-owned): make `'enabled' => env('INERTIA_SSR_ENABLED', true)` and add `<env name="INERTIA_SSR_ENABLED" value="false"/>` to `phpunit.xml` so a local bundle never slows or breaks the tests.
3. Deploy script: `npm ci && npm run build:ssr`, then `php artisan inertia:stop-ssr --graceful`.
4. Run `php artisan inertia:start-ssr` under a supervisor (autorestart, `user=` the app user). Health check: `php artisan inertia:check-ssr`.
5. Listen for `Inertia\Ssr\SsrRenderFailed` and log it.
6. Verify with `curl -s https://host/properties | grep "<h1"` and by disabling JavaScript in the browser; check the console for hydration warnings.
