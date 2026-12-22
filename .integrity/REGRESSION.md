# IntegrityOS Regression Map

| Module / Boundary | Downstream Consumers | Acceptance Command |
| :--- | :--- | :--- |
| `bootstrap/app.php` & `app/Http/Middleware/*` | All HTTP web routes, auth/RBAC, maintenance, idle timeout | `php artisan test` (via `.github/workflows/ci.yml`) |
| `deploy/install.php` | Shared-hosting first-run installation | Manual verification on staging cPanel + `php -l deploy/install.php` |
| `deploy/cpanel-root-htaccess.txt` & `deploy/router-test.php` | Merged-root cPanel webroot security & local router parity | `php -l deploy/router-test.php` + 403 check on `.env`, `*.zip`, `storage/app/private/` |
| `scripts/build-cpanel-bundle.sh` | Release bundle assembly | `bash -n scripts/build-cpanel-bundle.sh` |
| `routes/web.php` & `app/Http/Controllers/*` | Public site, Client/Vendor/Staff/Manager/Owner/WebManager portals | `php artisan test` |
