# VaratiyaBD — Progress

Legend: `[x]` completed & verified · `[~]` in progress · `[ ]` pending.
Rule: update this file after every task (files touched, decisions, tests, open issues, next task). Never tick a box without verification.

## Project information

- **Name:** VaratiyaBD — Bangladesh rental-property marketplace (Bangla first, English second).
- **Stack:** Laravel 13.48, PHP 8.3, Inertia v3 + React 19 + TypeScript, Tailwind v4, Wayfinder, vite-plus, Pest 4, Larastan, Pint. Dev DB MySQL (Laragon); tests SQLite in-memory.
- **Status (2026-12-22):** Lean MVP in progress on branch `mvp/integration` (not merged to `master`). **Waves 0-2 (foundation, modules A-E, integration + SEO/i18n) done and verified; Wave 3 (verification) not started.** Plan: `C:\Users\IC 20\.claude\plans\d-laragon-www-varatiyabd-demo-purring-rivest-of-03eb8fbc-3093-4af7-8b3c-a2cacc61abbf.md`.
- **Design reference:** `demo/*.png` (brand in mockups is "Basa Lagbe"; product name is VaratiyaBD).

## Audit summary (2026-12-22)

| Area          | Finding                                                                                                                                                                                                                                                                                                                               |
| ------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Working       | Boot, `welcome` page via Inertia, Vite build (5s), Pest 2/2, Pint, PHPStan L7, `tsc`, `vp check`                                                                                                                                                                                                                                      |
| Missing       | Authentication (no routes/controllers), roles/permissions, all domain models/tables, admin, i18n, Bangla font, map/icon libs, real layouts/components                                                                                                                                                                                 |
| Risks         | `HandleInertiaRequests` shares the whole `User` model; Instrument Sans has no Bangla glyphs; CI triggers on `main` but branch is `master`; `/.claude` and `/CLAUDE.md` are git-ignored; `app.blade.php` has a dark-mode class hook but no UI for it; Boost's `post-update-cmd` runs `boost:update` (may refresh Boost-managed skills) |
| Do not change | `AGENTS.md`, Boost-managed skills, `.env`, applied migrations                                                                                                                                                                                                                                                                         |

## Development progress

### Project setup & Claude environment

- [x] Project audited (structure, stack, config, tests, CI)
- [x] Baseline checks recorded (see Test results)
- [x] Custom skills created: `ui-ux-design`, `authentication-security`, `marketplace-business-logic`, `database-design`
- [x] External skills vetted & installed: `frontend-design`, `web-design-guidelines`
- [x] `CLAUDE.md` created
- [x] `Progress.md` created
- [ ] Decide whether to un-ignore `/.claude` custom skills and `/CLAUDE.md` in `.gitignore` (user decision)
- [ ] Fix CI branch trigger (`main` vs `master`)

### Lean MVP — Wave 0 Foundation (done 2026-12-22, branch `mvp/integration`)

- [x] Packages added (approved): `intervention/image`, `leaflet`, `react-leaflet`, `lucide-react`, `@types/leaflet`
- [x] Schema: 9 migrations, 9 enums, 22 models, factories, schema/model tests (agent 0a)
- [x] Design system: Bangla font (Hind Siliguri via Bunny link), tokens, 3 layouts, ui components, `PropertyCard`, i18n (`bn`/`en`, `useT`) (agent 0b)
- [x] Route module loader (`routes/modules/*.php`, loaded at root = bn and under `/en` with `en.` names), `SetLocale`, `App\Support\Locale`, `config/varatiya.php`, `BaseAppNotification`
- [x] Safe Inertia shared props (trimmed user, never the full model), `HasLocalePreference`, morph map
- [x] CI branch trigger fixed (`main` -> `master`)
- [ ] MySQL dev: migrations only checked with `migrate --pretend`; **not applied** (needs user go-ahead)

### Lean MVP — Wave 1 Modules (done 2026-12-22, branch `mvp/integration`)

Five parallel agents in git worktrees, merged A -> B -> C -> D -> E, each branch reviewed by a read-only code-reviewer agent; review findings fixed (see Bugs found).

- [x] A Auth & accounts: register/login/logout/reset/email-verify, admin approval of every account, status screen, `approved` + `role:` middleware, admin login, admin user queue, `varatiya:create-admin`, profile + password
- [x] B Catalog & locations: idempotent seeders (8 divisions, 64 districts, curated Dhaka/Chattogram/Khulna places, categories, attributes), admin CRUD, cached `/reference/*` endpoints, `LocationCascade`/`CategorySelect` components
- [x] C Properties: seller wizard + images (WebP, thumbs), `PropertyWorkflow` status machine + history, re-approval rules, renew/expiry command, admin moderation, notifications
- [x] D Discovery: home, filtered list, radius (bbox + Haversine) + Leaflet map search, details page (JSON-LD, canonical), category/location landing pages, view recorder
- [x] E Engagement: contact reveal -> inquiry (rate limited), inbox, favourites, reports + admin review, notification centre, `SellerStats`; exported `ContactActions`, `FavouriteToggle`, `ReportDialog` (not yet mounted on the details page: Wave 2)
- [ ] Not browser-verified yet (Wave 3). Only D's agent ran a Playwright smoke test (home, details, map render).

### Lean MVP — Wave 2 Integration, dashboards, SEO/i18n (done 2026-12-22, branch `mvp/integration`)

- [x] F Dashboards: role-aware `/dashboard` (seller stats, attention list, buyer favourites/inquiries), `/admin/dashboard` (`AdminStats`, activity feed), `/settings` (language), `StatusBadge` changes_requested tone
- [x] H Integration: `ContactActions`, `FavouriteToggle`, `ReportDialog` mounted on the details page and cards; one `PropertyCardResource` (duplicate card builders removed; fixed favourites-page links missing the `id-` prefix); notification URLs verified to resolve; no phone/email in any Inertia prop (test walks the props)
- [x] G SEO/i18n: hreflang/canonical/OG (`SeoData`), `robots.txt`, `sitemap.xml`, 8 static pages (Terms/Privacy marked draft), `lang/bn/*`, i18n completeness test suite, SSR evaluated (`docs/ssr-evaluation.md`, not enabled)
- [x] Lead: locale-aware `redirectUsersTo`, `DatabaseSeeder` seeds reference data only, `INERTIA_SSR_ENABLED` env toggle
- [ ] Browser verification of Wave 1+2 UI (Wave 3); MySQL runtime verification (Wave 3)

### Lean MVP — Wave 3 Verification (done 2026-12-22, branch `mvp/integration`)

- [x] Security review → fixes: login timing equalised + per-email cap (30/h), named throttle buckets on every throttled route, `approved`/`role` gates run before route-model binding, `SecurityHeaders` middleware, `EncryptHistory` + history cleared on logout, trusted proxies via `config/varatiya.php`, sitemap part overflow → 404, MySQL session timezone UTC. Route access matrix test (`tests/Feature/Security`) covers every route in root and `/en`. Open items in `docs/security-notes.md` (CSP, `trustHosts`, admin MFA, public exact coordinates).
- [x] MySQL audit → `ESCAPE '!'` keyword search (was invalid on MySQL), cached sitemap part count. **Real MySQL run**: migrations applied to the dev DB (non-destructive), reference seeders run twice (idempotent: 8 divisions, 64 districts, 4 categories, 36 attributes, no demo data), full suite green on a separate `varatiyabd_test` MySQL database, HTTP smoke of public pages incl. radius search on the dev DB.
- [x] Browser E2E (Chromium, bn + en spot checks, 375/768/1280) found 1 blocker + 4 major bugs, all fixed: moderation actions returned 500 (readonly props on a queued notification subclass; round-trip test added), no branded 404/403/5xx page (added), stale heart after Back, horizontal scroll on wizard and `/admin/users`, success toast never dismissing. Also: wizard step-1 validation, map radius centre, number localisation, cover copy, form `noValidate`, 44px targets.
- [x] A11y pass: focus management after navigation, live announcements, roving tabs, menu closing, contrast, headings, Bangla line-height, plural rules, `aria-disabled` async buttons.
- [x] Product calls made by the lead (user delegated them): address, road and contact phone / WhatsApp edits on an approved listing go back to review; `APP_NAME=VaratiyaBD` in `.env`; unused Instrument Sans font plugin removed and `demo/` excluded from the formatter, so `npm run check` is now fully green.
- [ ] Not verified: native-speaker review of Bangla copy, screen-reader testing, real devices, Leaflet touch controls, optimistic move/set-cover UX.
- [ ] Launch blockers (outside code): production map tile provider, verified location dataset, SMTP provider, legal Terms/Privacy text, CSP rollout.

### Remaining of the original checklist (superseded by the waves above)

- [ ] Architecture: confirm open product questions (`.claude/skills/marketplace-business-logic/references/open-questions.md`)
- [ ] UI/UX: design tokens in `app.css`, Bangla font, layouts, `components/ui`
- [ ] Frontend: public pages (home, listing, details, map), i18n
- [ ] Backend: models, services, policies
- [ ] Authentication: register/login/logout/reset/verification, account-status middleware, safe Inertia shared props
- [ ] Database: migrations, factories, reference-data seeders (proposed schema in `database-design/references/proposed-schema.md`)
- [ ] APIs (only if needed)
- [ ] Marketplace features: listings, approval workflow, search/radius, inquiries, favorites, reports
- [ ] Admin panel
- [ ] Testing: auth, authorization, listing, admin suites
- [ ] Security hardening: headers, upload rules, cookie config for production
- [ ] Deployment

## Completed tasks — details

### Claude environment setup (2026-12-22)

- **Created:** `CLAUDE.md`, `Progress.md`; skills `.claude/skills/{ui-ux-design,authentication-security,marketplace-business-logic,database-design}/` (each with `SKILL.md` + `references/`); installed `.claude/skills/frontend-design/` (+ `LICENSE.txt`) and `.claude/skills/web-design-guidelines/` (+ `references/command.md`).
- **Modified:** none of the existing files. A temporary route skeleton and npm packages (leaflet, react-leaflet, lucide-react) added earlier in the session were reverted at the user's request; `git status` was clean afterwards.
- **Decisions:**
    - Enum names standardized across skills: `UserRole`, `UserStatus`, `PropertyStatus`.
    - Contrast-safe brand tokens: mockup green `#16A34A` fails 4.5:1 with white text (3.30) → `#15803D` for buttons/links (5.02); mockup green kept for icons/markers only.
    - Not installed on purpose: third-party security/code-review skills (copyleft or dependency-pushing); duplicates of Boost skills.
    - Third-party skills: `frontend-design` verbatim (Apache-2.0); `web-design-guidelines` MIT, `command.md` hash verified, maintainer "Updating the Guidelines" section (shell commands) removed.
- **Pending user decision on npm packages** for the future map/icons (leaflet, react-leaflet, lucide-react were approved in chat, then the work was narrowed; re-confirm when feature work begins).

## Bugs found / fixed

- Wave 2 review fixes: default `noindex` for private pages sat inside the Inertia head slot and would vanish under SSR; sitemap listed empty categories that render noindex; JSON-LD URLs followed the request host instead of `APP_URL`; out-of-range list pages stayed indexable; dashboard buyer cards broke after the card-builder merge (caught by tests and PHPStan).

- Wave 1 review fixes: MySQL-invalid `LIKE ... ESCAPE '\'` in keyword search (every `q` search would 500 on MySQL); contact/report rate limits bypassable by parallel requests; `wa.me` link missing after a same-day call reveal; guest `?redirect=` ignored (now safe relative paths only); no per-IP login throttle; view counts inflatable without cookies; canonical redirect dropped the query string; approval did not re-check completeness; typed decimals lost in map picker; Bangla digits rejected in numeric attributes; inactive attribute values deleted on edit; array input to select attribute caused 500; inactive/mismatched locations accepted; expiry command aborted on first failure; submit authorised after saving; image pixel cap lowered, orphan files cleaned.

- Found (not fixed, out of setup scope): shared Inertia `auth.user` exposes the full model; CI branch mismatch; no Bangla-capable font.
- Fixed: skill enum-name inconsistency (`Role`/`AccountStatus` → `UserRole`/`UserStatus`) in `authentication-security`.

## Files changed

New: `CLAUDE.md`, `Progress.md`, `.claude/skills/{ui-ux-design,authentication-security,marketplace-business-logic,database-design,frontend-design,web-design-guidelines}/**`. Both `CLAUDE.md` and `.claude/` are git-ignored.

## Database changes

None.

## Authentication progress

Design-only (in `authentication-security` skill). No code.

## UI/UX progress

Design rules and token proposal only (in `ui-ux-design`). No UI built.

## Security progress

Checklist and target rules documented; no hardening applied yet.

## Wave 4 (follow-ups after the MVP, 2026-12-22) — merged on `mvp/integration`

- Security: CSP as `Content-Security-Policy-Report-Only` (`CSP_MODE`), `trustHosts` in production (`TRUSTED_HOSTS`).
- Inquiries: new `Viewed` status (auto-set when the seller opens the inbox, `viewed_at` column). Admin accounts now sign in only at `/admin/login`; `/login` rejects them with the generic failure.
- Listings: attributes can be scoped to subcategories (pivot table; mess/hostel fields only for mess and hostel), optional city select in the wizard, optimistic image move/cover, `properties:purge-archived` (daily, 90 days, `LISTING_ARCHIVE_RETENTION_DAYS`) and file removal on force delete.
- SEO/infra: sitemap cache flushed by model observers on visibility changes, slug-redirect and hreflang tests, `ci-mysql` job in `.github/workflows/tests.yml` (first real run happens on the first PR/push to `master`).
- Demo data: `DemoSeeder` (`php artisan db:seed --class=DemoSeeder`; not part of `DatabaseSeeder`, refuses production, skips on a second run) creates 18 demo accounts (all password `password`; admin `admin@varatiyabd.test` via `/admin/login`), 41 listings in every moderation state with 61 Pexels photos (`database/seeders/demo/images/CREDITS.json`), inquiries, favourites, reports, views and an audit trail. It was run on the MySQL dev DB (after applying the two Wave 4 migrations) and checked in a browser (home, details, map search, admin dashboard and review list, mobile list). Browser check found and fixed: select attributes showed their stored key (`north`) instead of the label, and the CSP contained invalid `[::1]` sources.
- Gate after the last merge: Pest 1004 passed on SQLite and on MySQL (`varatiyabd_test`); Pint, PHPStan (0 errors), `types:check`, `npm run build` pass. The optimistic image UI and the city/attribute UI were checked by tsc and lint only, not in a browser.

## Wave 5 / Phase 2 (2026-12-23) — merged on `mvp/integration`

- Visit requests (SRS 12): `visit_requests`, `VisitStatus` transition table in one place, buyer/seller dashboard `/my-visits`, admin read-only list, phone shown only once Accepted, rate limit 10/hour.
- Saved searches (SRS 11.2): `saved_searches` with whitelisted/normalised criteria, max 20 per user, `saved-searches:notify` hourly digest (one per search per 6 h), save button on `/properties` and `/map-search`.
- Contact + support (SRS 13): public `/contact` form (honeypot, signed min-fill-time, throttle, private attachment), `contact_messages`, `support_tickets` (`TKT-YYYY-NNNNN`), threaded replies, internal notes, assign/priority/status, admin pages.
- Seller public profile (SRS 15): `/sellers/{id}-{slug}`, `VerificationLevel`, admin verify/unverify, sitemap and SEO, never shows phone/email.
- Wiring done by the lead: nav links (sidebar, account menu on phones, admin sidebar), admin dashboard cards (open tickets, new messages, pending visits), DemoSeeder data for all of it (12 visits, 6 saved searches, 5 tickets, 4 contact messages).
- Reviews/ratings are NOT built on purpose (SRS 16: architecture only until enough interaction).
- Test hygiene fix: `tests/TestCase.php` now fakes the `public` and `local` disks for every test. Before this, tests that force-delete a listing removed the real `storage/app/public/properties/{id}` folder (test ids start at 1) and deleted demo photos on the dev machine.
- Gate: Pest 1449 passed on SQLite; 1449 on MySQL `varatiyabd_test` except two tests that only fail on MySQL (JSON key order, auto-increment id), fixed afterwards and re-run on MySQL; Pint, PHPStan 0, `types:check`, `npm run check`, `npm run build` pass. Not browser-tested: saved-search button/page, visit dialog, ticket reply UI, contact form submit, English pages.
- Incident: the MySQL dev DB `varatiyabd` was found recreated (all 17 migrations in batch 1, no users or listings) at 04:52 UTC while checking photos. The test suite and `tinker` were ruled out with a canary row. Cause: the owner ran `migrate:fresh --seed` by hand (confirmed 2026-12-23), so this was not a bug. The demo data was restored with DemoSeeder (18 accounts, 41 listings, 157 photos).

## Test results (2026-12-22, end of Wave 3)

- `php artisan test --compact`: 925 passed on SQLite `:memory:` and 925 passed on MySQL (`varatiyabd_test`); `pint --test` pass; `phpstan analyse` 0 errors (PowerShell); `npm run types:check` pass; `npm run check` pass (0 warnings); `npm run build` pass.

## Test results (2026-12-22, end of Wave 2)

- `php artisan test --compact`: 899 passed (10064 assertions); `pint --test` pass; `phpstan analyse` 0 errors (PowerShell); `npm run types:check` pass; `npm run build` pass. `npm run check` fails only on the SRS markdown.

## Test results (2026-12-22, end of Wave 1)

- `php artisan test --compact`: 753 passed (5910 assertions); `pint --test` pass; `phpstan analyse` 0 errors (PowerShell); `npm run types:check` pass; `npm run build` pass.
- `npm run check` fails only on formatting of `demo/VaratiyaBD_SRS_v2.2_Updated.md` (user's document, untouched).
- Known gap: tests run on SQLite only. A MySQL-only SQL bug (`ESCAPE '\'`) was caught by review, not tests. Wave 3 must exercise search on real MySQL.

## Test results (2026-12-22, end of Wave 0)

- `php artisan test --compact`: 116 passed (521 assertions); `pint --test` pass; `phpstan analyse` 0 errors (**run from PowerShell**; Git Bash's lowercase `d:` path makes Larastan report false `env()` errors); `npm run types:check` pass; `npm run build` pass.
- `npm run check` fails only on formatting of two Markdown files (`PROGRESS.md`, `demo/VaratiyaBD_SRS_v2.2_Updated.md`) that were added after the baseline; no code issues. Fix needs either reformatting the SRS or an ignore entry in `vite.config.ts` (owner approval).

## Test results (baseline 2026-12-22, before any app change)

- `php artisan test --compact`: 2 passed (requires `public/build` manifest — run `npm run build` first on a fresh checkout; without it ExampleTest returns 500)
- `vendor/bin/pint --parallel --test`: pass
- `vendor/bin/phpstan analyse`: 0 errors
- `npm run types:check`: pass
- `npm run check`: pass (13 files formatted, 8 linted, no warnings)

## Build results

`npm run build` succeeded (2026-12-22). Not re-run after the skill/docs-only changes (no app code touched).

## Known limitations

- Skills describe _target_ conventions; the proposed schema and lifecycle are defaults awaiting product-owner confirmation (31 open questions).
- Laravel Boost MCP timed out on connect during this session; skill API claims were verified against `vendor/` source instead. Inertia v3 automatic XSRF header, policy auto-discovery outside `App\Models`, `dimensions`/`current_password` rules, and `Limit`/`RateLimiter::for` usage are marked "verify" in the auth skill.
- Skill frontmatter accepts only documented fields; `license`/`metadata` are accepted but unused. Skills were not trigger-tested in separate fresh sessions.
- Font availability on bunny.net (Hind Siliguri, Noto Sans Bengali) was confirmed by HTTP 200 only; weight lists unverified.

## Wave 6 / Hardening (2026-12-23) — on `mvp/integration`

- Read-only review of the Wave 5 diff found no authorization or privacy holes (IDOR, phone/email exposure, internal notes, attachments, saved-search command all checked). Three smaller issues were confirmed and fixed:
    - A visit "accept" sent through the wrong route notified the actor instead of the other party; the event is now derived from the previous status (test added).
    - Ticket replies had no throttle; `support.reply` now allows 10 per 10 minutes.
    - The contact form token was replayable; it now carries a nonce and is single-use (test added).
- "Verified owner" copy replaced by "Verified by admin" / admin-verified advertiser (the badge never meant ownership). Demo data text updated to match.
- Mobile visit tabs no longer wrap their labels.
- Evidence: Pest 1451 passed on SQLite; the full suite (1449 tests, before these fixes) also passed on MySQL `varatiyabd_test`; PHPStan 0; Pint, `npm run check`, `types:check`, build all pass.
- Browser (Playwright, Bangla): contact form (mobile), save-search button, saved-searches page and delete dialog, visit request dialog, admin visit list, admin contact messages (list and detail), admin user page with verification card — no console errors. Not browser-checked: ticket reply, English pages, form submits (covered by tests only, to avoid writing fake rows into the dev DB).

## Wave 7 / Phase 4 (2026-12-23) — merged on `mvp/integration`

- Settings foundation (lead): `system_settings` table, allowlisted `SettingsRegistry` (groups auto-discovered from `app/Support/Settings/Groups`, General always first), `App\Services\Settings` (cached, transactional, validated, audited in `activity_logs` with sensitive values masked, falls back to defaults), schema-driven admin controller at `/admin/settings/{group}`.
- 7a: admin settings page; groups General, SEO, Social, Maintenance; maintenance mode (503 + Retry-After for everyone except signed-in admins; admin login, `/up`, robots and sitemaps stay reachable; banner for admins); footer, `/contact` and SEO default description read the stored values.
- 7b: AdSense — `ads` group (master switch, publisher id, 10 placements with slot id and device rule), shared `ads` prop (null while off), `<AdSlot>` (never on auth/dashboard/admin/noindex pages, labelled, reserves space), `/ads.txt`, CSP extended only when ads are active.
- 7c: admin Analytics at `/admin/analytics` (7/30/90 days, KPIs with change %, daily series bucketed in Asia/Dhaka, funnel, top listings and locations, status and category splits) with SVG charts and no chart dependency; one migration adds `created_at` indexes.
- Fixes by the lead after merging: General group first in the registry, `ads` group in settings tests, MySQL-safe audit assertion, missing `settings.groupHint.ads` translation (found in the browser) and a test that every group, hint and field is translated in both languages.
- Evidence: Pest 1564 passed on SQLite; the full suite (1562 tests before the last small fixes) passed on MySQL `varatiyabd_test`; PHPStan 0; Pint, `npm run check`, `types:check`, build pass. Migrations applied to the dev DB (non-destructive).
- Browser (Playwright, Bangla, MySQL dev DB): analytics page; settings pages (desktop and 390px); saving settings and seeing them in the footer and `/contact`; maintenance mode (guest 503 with Retry-After, admin sees banner and the site); public pages with ads off show no ad units and no console errors. All test values were removed afterwards.
- Not verified: real AdSense rendering (needs an approved account and publisher id), the CSP host list (taken from third-party guides; CSP stays report-only), no consent banner yet (SRS 22.6), Bangla copy not reviewed by a native speaker.

## Wave 8 / Phase 5 (2026-12-23) — merged on `mvp/integration`

- 8a CMS pages (SRS 17.1, 17.7, lean): `cms_pages` table; admin CRUD at `/admin/pages` with Bangla/English tabs, section and FAQ editors (plain text only, no HTML), draft / published / scheduled (Dhaka time), preview with noindex, share image upload. A published row overrides a built-in page (about, help, faq, how-it-works, safety, terms, privacy) per locale and field and falls back to `lang/` text; custom pages live at `/p/{slug}`; sitemap and footer links included. No section builder, no seeded legal text: the owner pastes the real Terms and Privacy via `/admin/pages`.
- 8b Cookie consent (SRS 22.6): `privacy` settings group (`consent_required`, banner text override, policy URL), `useConsent` store and `ConsentBanner`, footer "কুকি সেটিংস" link. AdSense script and slots do not load until advertising consent is granted; Global Privacy Control / DNT counts as declined. The banner appears only when ads are active (with ads off nothing needs consent).
- 8c Email (SRS 14.3–14.6, lean): per-user email preferences by category (mandatory mail always sends; only the mail channel is affected), admin-editable templates for 27 notification types (subject and message lines, placeholders, preview, reset; verification and reset mails are not templatable), email log with filters and a 90-day prune command, `email` settings group (from name, from address, reply-to). Not built: SMTP credential storage, test-email button, duplicate-send prevention.
- Lead fixes after the merge: conflicts in dashboard i18n, `AdminLayout`, `nav.ts` and `SettingsGroupsTest` resolved (group order: general, ads, email, maintenance, privacy, seo, social), one MySQL-only JSON key-order assertion in `CmsAdminTest` changed to `toEqual`.
- Evidence: Pest 1794 passed on SQLite; the full suite on MySQL `varatiyabd_test` ran 1794 with that single JSON-order failure, fixed and the CMS tests (83) re-run green on both databases; PHPStan 0; Pint, `npm run check`, `types:check`, build pass. The full MySQL suite was not re-run after that one assertion change. Migrations applied to the dev DB (non-destructive): cms_pages, email_preferences, email_templates, email_logs.
- Browser (Playwright, Bangla, MySQL dev DB, 8b browser-checked by its agent on a temp DB): `/admin/pages`, an email template edit page, `/admin/email-logs`, `/admin/settings/email` and `/privacy`, the account email preferences card render with no raw keys; public home with ads off shows no banner, ad units or Google scripts and has no console errors. Nothing was saved to the dev DB.
- Not verified: saving a CMS page or template through the UI on the dev DB (covered by tests only), sending real mail, the consent banner with real AdSense, Bangla copy by a native speaker.

## Wave 9 / Phase 6 (2026-12-23) — merged on `mvp/integration`

- 9a Place management (SRS 7.7–7.10): `places` table (16 categories, source, verification status, visibility, Bangladesh coordinate bounds), admin `/admin/places` (filters, Leaflet picker, verify / reject / archive, duplicate detection with explicit confirm, CSV import with dry run and licence confirmation, audit), members suggest missing places at `/my-places` (rate limited, admins notified), public autocomplete and a landmark chip in map search ("near X, N km"). `PlaceSeeder` holds 24 approximate landmarks and is registered in `DatabaseSeeder`; it was NOT run on the dev DB. No geocoder or OSM import.
- 9b Reviews (SRS 16): complete module shipped switched OFF (`reviews` settings group, `enabled` default false). Eligibility needs a recorded interaction (inquiry, or accepted/completed visit) inside a window; moderation queue, review reports, seller reply, notifications, cached aggregates. While off: public routes 404, no UI, no JSON-LD; admin pages stay reachable with an "off" banner. No fake reviews seeded.
- Lead work: merged 9b then 9a (conflicts only in `AppServiceProvider` morph map and the `dashboard.*.json` tails, both sides kept).
- Evidence: full Pest 2033 passed on SQLite and 2033 on MySQL `varatiyabd_test`; 13 JS tests (`npx vp test run`); PHPStan 0; Pint, `npm run check`, `types:check`, build pass. Dev DB migrations applied (non-destructive): reviews, review_reports, places.
- Browser (Playwright, Bangla, dev DB): `/admin/places`, `/admin/reviews` (off banner), `/admin/settings/reviews`, `/map-search` (combobox and map render), no console errors from the pages. Agents also checked their screens at 390px and desktop on temp databases.
- Not verified: keyboard arrow navigation in the landmark combobox in a real browser; place and review flows on the dev DB (empty tables, tests only); seeder coordinates are approximate; seller-profile JSON-LD `aggregateRating` sits on a `Person` entity, which schema.org does not define, so no rich result; Bangla copy not reviewed by a native speaker; "ডিফল্ট: 90" in the reviews settings shows ASCII digits.

## One-command demo seed (2026-12-23) — on `mvp/integration`

- `php artisan db:seed` now also runs `DemoSeeder` and the new `DemoContentSeeder` outside production (reference data only in production). Demo password is `12345678` for every `@varatiyabd.test` account (older demo accounts are reset to it on the next seed). `WithoutModelEvents` was removed from `DatabaseSeeder` because the CMS/sitemap observers need model events.
- `DemoContentSeeder`: generated (copyright-free) silhouette avatars for every demo account, 3 CMS pages (2 published, 1 draft), 12 reviews (approved/pending/hidden, 1 report) and switches `reviews.enabled` on. `DemoSeeder` also creates the `public/storage` link when missing.
- Listing page seller card now shows the seller avatar (`avatar_url`; `PropertySearch` selects `avatar_path`).
- Evidence: real `db:seed` on a temp SQLite file took about 2m14s: 18 users, 41 listings, 157 images, 12 reviews, 3 pages, 24 places, no broken images on home, list, detail and seller pages, admin login with `12345678` worked. Dev MySQL DB was not seeded. Manual and PDF updated.

## Map system, Stage A: foundation (2026-12-24) — uncommitted in the working tree

- `/map-search` now draws with MapLibre GL (new dependency `maplibre-gl`, lazy-loaded on that page only) on free OpenFreeMap tiles. Styles: street, light, dark, 3D buildings, standard OSM; satellite (Esri) stays hidden until `MAP_SATELLITE_KEY` is set. Controls: zoom, compass, full screen, my location with accuracy ring, reset, scale. Names on the map follow the site language.
- Fallbacks: the standard map when a style cannot load, the earlier Leaflet map when the browser has no WebGL2. Location pickers and the listing mini map still use Leaflet.
- New `map` settings group (`/admin/settings/map`): map search and GPS on/off, centre, zoom, radius options, default radius, default style, styles on offer. `App\Services\Map\MapSettings` is the single source; radius options and centre left `config/varatiya.php`. With map search off, `/map-search` redirects to the list with the same filters.
- CSP allows the configured map hosts in `img-src` and `connect-src`, plus `worker-src 'self' blob:`. No migration.
- Clustering, places, directions and navigation (and their admin switches) are Stages B and C.
- Evidence: Pest 2056 on SQLite, run in three parts: 2051 passed; the other 5 (an exact CSP string, a sitemap query count, and 3 image tests that clashed because the parts shared a temporary folder) were fixed or isolated and passed on re-run. 149 map, settings and search tests on MySQL `varatiyabd_test`; 18 JS tests; PHPStan 0; Pint, `types:check`, `npm run check`, build pass.
- Browser (headless Chrome, temporary SQLite copy of the dev data): all five styles, marker preview by click, tap and keyboard, pick a centre, "search this area", GPS (mocked), full screen, 390px, blocked style, no WebGL2, saving admin settings.
- Not verified: satellite (no key), a real phone GPS, Safari and Firefox.

## Map system, Stage B: search, markers, list sync (2026-12-24) — uncommitted in the working tree

- `GET /map-search/markers`: every match as a light marker (id, position, rent, type), at most 2,000, same filters and total as the list. `GET /map-search/data?page=` pages the list (30 per page; without `page` it answers as before). `GET /map-search/cards/{id}` gives one public listing's card for a preview.
- The map groups nearby listings (count in the page language, choosing one zooms in) and draws single ones as rent markers with an icon and colour for 8 types (`App\Enums\MapMarkerType`). Hover or keyboard focus previews, click or tap pins. A chosen listing the list has not loaded yet shows on top of the list. New admin switch `map.clustering`.
- "Search as I move the map" switch (off by default) beside the "search this area" button; both also show in full screen.
- Search box (`GET /map/search`): own divisions, districts, thanas, areas and verified places at once, then roads and addresses from Photon in a second request when there are fewer than 5 own results. Only the typed text is sent, by the server; 24 h cache, one minute pause after a failure, `GEOCODING_URL` swaps or switches off the provider.
- Fixed: on SQLite only, a radius search returned the whole square around the circle (PDO binds floats as text). MySQL was always right.
- Evidence: Pest 2090 passed on SQLite (three parts); 172 map and discovery tests on MySQL `varatiyabd_test`; 26 JS tests; PHPStan 0; Pint, `types:check`, `npm run check`, build pass. No migration, no new dependency.
- Browser (headless Chrome, temporary SQLite copy plus 300 generated listings): group counts add up to the list total, group zoom, hover, keyboard, listings on one spot, list to map and back, search by area and road with the real Photon, search as I move, 390px English, clustering off, Leaflet fallback.
- Not verified: a real phone, Safari and Firefox, speed with thousands of listings (Stage D).

## Map system, Stage C: places, directions, navigation (2026-12-24) — uncommitted in the working tree

- Places: 14 kinds as chips on the map, from zoom 14, read from the map tiles (OpenStreetMap, only shown, never stored) and merged with our own verified places (`GET /map/places`). A place opens a card with directions and "listings near here"; the base map's own icons are clickable too. `PlaceCategory` has ten new cases (pharmacy, temple, church, mazar, cemetery, playground, ATM, hotel, police station, fuel station).
- Directions: `GET /map/route` (car, walk, bicycle; 2 to 5 points in Bangladesh) through `App\Services\Routing\OsrmRouter` behind `RouteProvider`. Default server: the public FOSSGIS OSRM. 10 min cache, 8 s timeout, 30 s pause after a failure, 60 requests a minute for the whole site (`ROUTING_URL`, `ROUTING_MAX_PER_MINUTE`). Panel with times per mode, up to 3 stops, swap, alternatives, steps and a share link that never holds the starting point (`/map-search?to=`). Opened from a listing preview, a place card or the listing page.
- Navigation: tilted map that turns with the traveller, turn banner, time, distance and arrival, speed when the device reports it, rerouting, voice when the browser has one, wake lock. Position is watched only between Start and End.
- New admin switches `map.directions` and `map.poi`. No migration, no new dependency.
- Evidence: Pest 2114 passed on SQLite (three parts); 301 map, discovery and place tests on MySQL `varatiyabd_test`; 42 JS tests; PHPStan 0; Pint, `types:check`, `npm run check`, build pass.
- Browser (headless Chrome, temporary SQLite copy, real OSRM and tiles): places on the street, standard and dark styles, routes in Bangla and English, alternatives chosen on the map, typed start, stop picked on the map, GPS denied, 390px, no WebGL2, and a simulated drive with turns, a wrong turn with reroute, arrival and end.
- Not verified: a real drive or walk with a phone, the voice (nobody listened), Safari and Firefox, a drive with stops, other routes offered during a drive (the trip tried had none).
- Known limits: car times ignore traffic; the phone screen must stay on; GPS needs HTTPS outside localhost; web server access logs may contain route coordinates.

## Map system, Stage D: speed, security, docs (2026-12-24) — uncommitted in the working tree

- Speed: benchmark with 20,000 public listings (25,000 rows) in MySQL `varatiyabd_test` only. List pages were over the 300 ms target for wide searches (30 km median 331 ms, whole country 365 ms). `PropertySearch` now sorts ids first and then loads one page of cards, `GeoDistance` works out the fixed part of the distance once in PHP, and listings well inside the circle skip the distance check: 185 and 245 ms. All medians are under 300 ms; one 95% figure (markers, 10 km) was 324 ms. Sixty mixed searches gave identical results before and after. A SPATIAL index was tried and was slower, so there is no migration.
- Security: site-wide limit for address search (`GEOCODING_MAX_PER_MINUTE`, default 60); new hourly `cache:prune-expired`, because Laravel leaves expired rows in the database cache; `page` capped at 1,000,000. New tests cover the limit of every map endpoint and that the outside servers get nothing about the visitor.
- CSP: map (five styles, places, route), home, list and listing pages ran with `CSP_MODE=enforce` in headless Chrome with nothing blocked. Dashboards and admin pages were not checked.
- Docs: new `docs/map.md`; `CLAUDE.md`, `docs/security-notes.md`, user manual and PDF (28 pages) updated.
- Evidence: Pest 2129 passed on SQLite (three parts); 316 map, discovery and place tests on MySQL `varatiyabd_test`; 42 JS tests; PHPStan 0; Pint, `types:check`, `npm run check` pass. No migration, no new dependency, no frontend source change.
- Not verified: many visitors at once, self-hosted OSRM and Photon, and the open points of Stage C.

## New home page, home page CMS, navigation (2026-12-29) — committed as `3869249`

- Navigation: "প্রপার্টি খুঁজুন" (`/properties`), map search, and menus for categories, areas and more, on desktop and in the mobile drawer. New footer. Shared prop `siteNav`.
- Home page: photo slider, wider search (division, district, category, type, highest rent), categories, selected listings, live map, latest, areas, how it works, reasons, owner invitation, FAQ. All listings and numbers are live data. The three ad places are kept.
- CMS: `/admin/homepage` changes text (Bangla and English), pictures, order and visibility, and picks listings; each section can be restored. New table `home_sections` (migrated on the dev DB, no seed). No new dependency.
- Docs: new `docs/homepage.md` with picture licences; `CLAUDE.md`, user manual and PDF (29 pages) updated.
- Evidence: Pest 2151 passed on SQLite (three parts); 316 home, CMS, search and map tests on MySQL `varatiyabd_test`; 46 JS tests; PHPStan 0; Pint, `types:check`, `npm run check`, build pass.
- Browser (headless Chrome, temporary SQLite copy of the dev data): home at 375 and 1280 px in Bangla and 768 px in English, header at 1280 px in both languages signed in and out, menus, slider, search, near me allowed and denied, map, listing page, login redirect for posting, every admin section saved, upload, wrong files, restore. No console errors. Fixed on the way: a slide with a new picture moved to the end of the list.
- Not verified: Safari, Firefox and a real phone; the ad places with ads switched on; Bangla copy not reviewed by a native speaker.

## Animated home page sections and page banners (2026-12-29) — committed as `ea58f26`

- Home page: drawn street hero (the photo slider stays as a choice), two new sections (`stats`, live totals on a pop-up map; `approval`, how a listing is approved), and motion in categories, areas, how it works, reasons and owner invitation.
- Other pages: drawn banner on listings, category, area, about, how it works, safety, help, FAQ, contact, sign in, registration and password recovery; drawing on 404 and empty search results; numbers count up on the seller page.
- CMS: `/admin/homepage` has the new sections and fields; new `/admin/page-banners`. New table `page_banners` (migrated on the dev DB, no seed). No new dependency.
- Evidence: Pest 2185 passed on SQLite (three parts); 259 CMS and discovery tests on MySQL `varatiyabd_test`; 49 JS tests; PHPStan 0; Pint, `types:check`, `vp check`, build pass. Home page grew by about 14 KB gzip (12 JS, 2 CSS) against a build of `3869249`.
- Browser (headless Chrome, temporary SQLite copy of the dev data): 13 public pages and the home page at 375, 768 and 1280 px, hover, tap, keyboard, reduced motion, search, seller sign-in to the post form, admin edits, wrong picture, own picture, hide and restore. Layout shift 0.0016, no console errors. Fixed on the way: the category door did not open on hover after its entrance, and the approval stamp could land early.
- Not verified: Safari, Firefox and a real phone; Bangla copy not reviewed by a native speaker.

## Interactive sections across the site (2026-12-29) — committed as `ea58f26`

- Home page: `budget` (rent slider, live counts per category, windows light up) and `visit` (viewing checklist on a drawn room). Text and settings in `/admin/homepage`; no new table or dependency.
- `stats`, `budget`, `approval` and `visit` can be put on about, how it works, safety, help and the listing page from the CMS.
- Listing page: total cost for a chosen number of months; the card photo grows into the gallery. The list no longer turns into skeletons while a listing opens.
- Elsewhere: a house grows with the steps of the listing form, dashboard numbers count up, the heart beats when a listing is saved, the bell rings for new notifications, FAQ answers open smoothly.
- Evidence: Pest 2190 of 2191 passed on SQLite. The one failure was `JsDictionaryTest`: two Bangla keys were missing; fixed with the story section below.
- Not verified: Safari, Firefox and a real phone; Bangla copy not reviewed by a native speaker. The text of the cost section is in the code, not the CMS.

## Brand film and story section (2026-12-30) — uncommitted in the working tree

- Film: "a to-let notice in the rain", 3:25, drawn in code, with sources, voice script and YouTube text in `demo/brand-video/`. Rendered files (`out/`) are not in git.
- Home page and about: new section `story`. It plays `public/videos/story.mp4` (720p, 20 MB); a YouTube link in `/admin/homepage` replaces it and clearing the link brings it back. Nothing is loaded before play is pressed. The people of the film stand below: pressing one shows their line and jumps to their part.
- `SecurityHeaders`: pages may frame `youtube-nocookie.com`, and media may come from the site or a blob (needed for jumping under `php artisan serve`). No new table or dependency.
- Font: Hind Siliguri draws the digit "১" with its loop cut off at 500 and filled in at 600, so prices could be misread. That one character now comes from the 400 file at 500 and the 700 file at 600 (`app.css`).
- Evidence (2026-12-30, final state): Pest 2195 passed on SQLite in three parallel parts (826, 789, 580); JS tests, PHPStan 0, Pint, `types:check`, `npm run check` and build pass. 268 CMS and discovery tests passed on MySQL `varatiyabd_test` with the first version of the section, not repeated since.
- Known, not changed: in development `/properties` logs a hydration warning, because the pagination links are absolute on the server and relative in the browser.
- Browser (headless Chrome): 375, 768 and 1280 px, both languages, keyboard start, reduced motion, admin link saved, refused and removed, jumping to a person.
- Not verified: Safari, Firefox and a real phone; the sound was measured, not listened to; whether the edge-tts voices may be published.

## Next recommended task

The user reviews and commits the story section (with `public/videos/` and `public/images/home/story/`). Before launch, settle the rights to the film's AI voices or record people (`demo/brand-video/voice-script.md`). Still open from the map system: try the navigation outdoors with a phone over HTTPS and, before launch, a production tile provider (`MAP_TILE_URL`) and a decision on self-hosting OSRM and Photon (`docs/map.md`).

## Last updated

2026-12-30 — Brand film and story section finished, uncommitted. Nothing pushed.
