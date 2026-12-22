# IntegrityOS State Ledger

- **EPOCH:** 1
- **BASE_SHA:** `2981ac45ce3de412e6163563c0a9161128518a77`
- **LAST_VERIFIED_SHA:** `2981ac45ce3de412e6163563c0a9161128518a77`
- **ACTIVE_NODE:** `M5` (`fix/system-integrity-hardening`)
- **RETRY_COUNT:** 0
- **REBASELINE_COUNT:** 0
- **OPT_PASS_COUNT:** 0
- **SUSPENDED_STACK:** none
- **EXTENSIONS:** none

## Verified Facts
- Stack: Laravel 13.17 (`php ^8.3`), MySQL, Vite 8, Tailwind CSS v4, PHPUnit 12.5 (`tests/Unit` + `tests/Feature`, 116 test files).
- Entry points: `public/index.php`, `routes/web.php` (726 lines, 53 controllers, 212 route action refs, 0 missing controllers/methods), `routes/console.php`, `artisan`, `/up`.
- Sandbox verification status: PHP/Composer unavailable locally; GitHub Actions CI added in `.github/workflows/ci.yml` to run PHPUnit + Vite build on PR.

## Remaining Owner Actions
- Purge historical `.zip` and `cj_bf.txt` blobs from Git history (`git filter-repo` / BFG) and rotate any real DB/session secrets that were inside `Tendaroder.zip` or `cj_bf.txt`.
- Wire Sentry (`sentry/sentry-laravel`) for production crash tracking and UptimeRobot against `/up`.
- Enable branch protection on `main` requiring CI checks.
