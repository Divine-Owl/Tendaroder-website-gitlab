# Changelog

All notable changes to PT Tenda Roder Indonesia (`Tendaroder-website-gitlab`) are documented in this file.

## [Unreleased]

### Security
- Hardened `deploy/install.php`: enforced lock guard (`403`) on POST once installed, stopped echoing `.env` `DB_PASSWORD` into HTML form values, required `INSTALL_TOKEN` when `APP_KEY` is already configured, added `no-store`/`noindex`/`X-Frame-Options: DENY` headers, and added explicit warning if self-deletion fails.
- Replaced hardcoded wildcard `$middleware->trustProxies(at: '*')` in `bootstrap/app.php` with env-configured `TRUSTED_PROXIES` (disabled by default in production).
- Added `Strict-Transport-Security` (HSTS) header on HTTPS responses in `App\Http\Middleware\SecurityHeaders`.
- Aligned `.env.example` `APP_URL` to HTTPS (`https://tendaroderindonesia.my.id`) to match `SESSION_SECURE_COOKIE=true`, and scrubbed real-looking cPanel DB/user identifiers.
- Added symmetric deny rules for `*.zip`, `storage/app/private/`, hidden metadata dirs, and stray debug files in `deploy/cpanel-root-htaccess.txt` and `deploy/router-test.php`.

### Hygiene & DevOps
- Removed ~185 MB of committed archive zips, DB dumps, and stray local debug captures (`Tendaroder-main-cpanel.zip`, `Tendaroder.zip`, `vendor.zip`, `database/dumps/database-backup.zip`, `database/dumps/sql.zip`, `cj_bf.txt`, `ev-live.html`, `now2.html`) from `HEAD` and updated `.gitignore`.
- Updated `scripts/build-cpanel-bundle.sh` exclusions (`*.zip`, `Tendaroder-main-cpanel.zip`, `/now2.html`, `/Catalogue`, `.github`, `.integrity`, `.impeccable`, `CHANGELOG.md`) and guarded `.env` presence before `mysqldump`.
- Added GitHub Actions CI (`.github/workflows/ci.yml`), Dependabot (`.github/dependabot.yml`), and IntegrityOS ledgers (`.integrity/`).
