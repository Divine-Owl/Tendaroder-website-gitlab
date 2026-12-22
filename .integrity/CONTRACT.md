# IntegrityOS System Contract

## 1. Stack & Geometry
- **Backend:** Laravel 13.17 (PHP `^8.3`), MySQL/MariaDB (database-backed session, cache, queue).
- **Frontend:** Blade (158 templates), Vite 8, Tailwind CSS v4.
- **Deployment:** cPanel merged-root bundle (`scripts/build-cpanel-bundle.sh` -> `deploy/cpanel-root/`).

## 2. Root Production Entry Points
- `public/index.php` (front controller; dual-layout for `public/` or merged cPanel root)
- `routes/web.php` (web & portal routes), `routes/console.php`, `artisan`
- `/up` (Laravel health check endpoint — recommended UptimeRobot target)

## 3. Shared Boundaries & Invariants
- **Global Middleware (`bootstrap/app.php`):** `RedirectOldSite`, `SecurityHeaders` (nosniff, SAMEORIGIN, Referrer-Policy, Permissions-Policy, HSTS on HTTPS).
- **Web Middleware (`bootstrap/app.php`):** `EnsureSiteIsNotUnderMaintenance`, `EnsureAccountIsActive`, `EnforceIdleTimeout` (30m WebManager idle limit), `ForceInitialPasswordChange`, `LocaleMiddleware`.
- **Proxy Trust:** Opt-in via `TRUSTED_PROXIES` env var only (never wildcard `*` by default in production).
- **Authorization (`app/Providers/AppServiceProvider.php`):** Centralized Gates (`manage-staff`, `manage-managers`, `manage-web-manager`, `approve`, `read-module`, `write-module`, `manage-catalog`, `manage-legal`) + `UserPolicy`.
- **Web Installer (`deploy/install.php`):** Fail-closed on GET and POST once `storage/framework/installed.lock` exists or `APP_KEY` is pre-set without `INSTALL_TOKEN`; never echoes `DB_PASSWORD` into HTML.

## 4. Generated / Do-Not-Commit Paths
- `vendor/`, `node_modules/`, `public/build/`, `deploy/cpanel-root/`, `/*.zip`, `database/dumps/*.zip`, `cj_bf.txt`, `ev-live.html`, `now2.html`.
