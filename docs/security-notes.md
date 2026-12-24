# Security notes (open items)

Wave 3 review, 2026-12-22. Fixed items are in git history; these remain.

- **Content-Security-Policy**: sent as `Content-Security-Policy-Report-Only` by default (`CSP_MODE=off|report-only|enforce`, `config/varatiya.php`). Before switching to `enforce`, browse the whole app in production with the console open and fix any violation reports. Known gap: fonts are loaded from `fonts.bunny.net`, and uploaded images are assumed to be same-origin: if they move to a CDN/S3 host, add it to `img-src` in `SecurityHeaders`. On 2026-12-24 the home, list, listing and map pages ran in `enforce` mode without a violation (headless Chrome, ads off); dashboards and admin pages were not checked. Uploaded images use `APP_URL`, so serve the site under that one host only.
- **Host header**: `trustHosts` is on (Laravel skips it in the local environment and tests). In production it trusts `APP_URL`, its subdomains and `TRUSTED_HOSTS` (comma separated). A wrong `APP_URL` returns 400 for every request, and load-balancer health checks that hit the server by IP need that IP/host in `TRUSTED_HOSTS`. Reset/verification links are still built from `APP_URL` when mail is queued: do not run `QUEUE_CONNECTION=sync` in production.
- **Admin MFA**: none; `/login` also admits admins (the separate `/admin/login` is cosmetic). Consider restricting admin accounts to the admin login and adding 2FA before launch.
- **Public data**: details pages show `full_address` and exact map coordinates (product decision).
- **Files of archived (soft-deleted) listings** stay on the public disk.
- `laravel/tinker` is a production dependency; consider moving it to `require-dev`.
