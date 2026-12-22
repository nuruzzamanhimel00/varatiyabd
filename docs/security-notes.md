# Security notes (open items)

Wave 3 review, 2026-12-22. Fixed items are in git history; these remain.

- **Content-Security-Policy**: not set. Roll out as `Content-Security-Policy-Report-Only` first. Needs: `script-src 'self'` + Vite nonce, `style-src 'self' 'unsafe-inline' https://fonts.bunny.net` (Leaflet inline styles), `font-src https://fonts.bunny.net`, `img-src 'self' data: blob:` + the host of `MAP_TILE_URL`, `connect-src 'self'`, `frame-ancestors 'self'`, `form-action 'self'`, `object-src 'none'`.
- **Host header**: `trustHosts` is not configured; reset/verification links are built from `APP_URL` when mail is queued (default). Do not run `QUEUE_CONNECTION=sync` in production.
- **Admin MFA**: none; `/login` also admits admins (the separate `/admin/login` is cosmetic). Consider restricting admin accounts to the admin login and adding 2FA before launch.
- **Public data**: details pages show `full_address` and exact map coordinates (product decision).
- **Files of archived (soft-deleted) listings** stay on the public disk.
- `laravel/tinker` is a production dependency; consider moving it to `require-dev`.
