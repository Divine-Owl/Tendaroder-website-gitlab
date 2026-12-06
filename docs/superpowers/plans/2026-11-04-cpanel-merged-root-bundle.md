# cPanel Merged-Root Deployment Bundle — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Produce a verified, ready-to-upload cPanel bundle where the web root and Laravel app root are the same directory (no symlinks, no shell), tested locally before handoff.

**Architecture:** A build script assembles `deploy/cpanel-root/` from the current repo: app code + vendor + moved public assets + a dual-layout `index.php` + security `.htaccess` files + a media-only `storage/` directory. Verification runs the bundle through `php -S` against the preview DB and asserts routes, styling, media, and deny rules. The bundle is zipped; a temp `.env` used only for testing is stripped before zipping.

**Tech Stack:** PHP 8.3+, Laravel 13, Apache `.htaccess`, Python3 `zipfile` (no `zip` binary), local `php -S`.

**Spec:** Approved design from conversation 2026-11-04: no shell (File Manager only), no symlinks, document root = app root, media served under `/storage/…` via `.htaccess` allow/deny, DB delivered via phpMyAdmin import of `database/dumps/sql.zip` (no migrate/seed on host).

## Global Constraints

- Bundle must NOT contain: `.env` (secrets), `.git`, `node_modules`, `storage/logs/*`, `database/dumps/*`, `Tendaroder.zip`, `vendor.zip`, `docs/` PDF, build scratch.
- Bundle MUST contain: `vendor/`, `app/`, `bootstrap/`, `config/`, `routes/`, `resources/`, `database/` (schema/seeders not required but harmless), `public/build/`, `public/img/`, `favicon.svg/ico`, root `index.php`, root `.htaccess`, `storage/app/public/` media, `storage/.htaccess`.
- Public URL shape must stay `/storage/…` (no code changes to filesystems config).
- `public/index.php` stays valid for classic layout too (dual-layout guard).
- No `zip` binary — use Python `zipfile`.
- Verification uses `DB_DATABASE=test_preview_main` and a temp `.env` inside the bundle that is deleted before zipping.
- Security: probing `.env`, `.git`, `*.sql`, `composer.*`, and `storage/` private internals must NOT return 200.

## Review Focus

- Misrouted asset requests (e.g. `/build/…` 404) → verified by loading the homepage and requesting a parsed asset URL.
- Media URL missing or symlink-dependent → verified by requesting a real media path from the DB.
- Private-path exposure (`.env`, `storage/framework`, `storage/logs`) → deny-probe checks.
- Broken dual-layout guard in classic layout → verify the repo still boots via `php artisan serve` after the `index.php` change.
- Empty `bootstrap/cache`/`storage` dirs missing from zip → verify zip listing contains required dirs.

---

### Task 1: Dual-layout `public/index.php`

**Files:**
- Modify: `public/index.php`
- Test: manual boot checks (below)

**Interfaces:**
- Produces: an `index.php` that works when `bootstrap/app.php` is beside it *or* one level up.

- [ ] **Step 1: Implement the layout guard**

```php
$base = is_dir(__DIR__.'/bootstrap') ? __DIR__ : __DIR__.'/..';
// then use: $maintenance = $base.'/storage/framework/maintenance.php'
//          require $base.'/vendor/autoload.php'
//          require_once $base.'/bootstrap/app.php'
```

- [ ] **Step 2: Verify classic layout still boots**

Run: `cd /run/media/ahmadprames/Data/Project/Tendaroder && DB_DATABASE=test_preview_main php artisan serve --host=127.0.0.1 --port=8001 &` then `curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8001/`
Expected: `200`

- [ ] **Step 3: Commit**

```bash
git add public/index.php
git commit -m "refactor: dual-layout index.php (classic public/ + merged cPanel root)"
```

### Task 2: Build script → `deploy/cpanel-root/`

**Files:**
- Create: `scripts/build-cpanel-bundle.sh`
- Create: `deploy/cpanel-root/` (generated output — gitignored)
- Modify: `.gitignore` (add `deploy/cpanel-root/`, `/deploy/*.zip`)

**Interfaces:**
- Consumes: current repo working tree, `public/` contents, `storage/app/public/`.
- Produces: `deploy/cpanel-root/index.php`, `.htaccess`, `storage/.htaccess`, `storage/app/public/**`, `build/**`, `img/**`, `vendor/**`, `app/**`, `bootstrap/**`, `config/**`, `database/**`, `routes/**`, `resources/**`, `.env.example`.

- [ ] **Step 1: Write `scripts/build-cpanel-bundle.sh`** (uses `rsync`/`cp`; excludes listed above; places temp `.env` from `./.env` for verification; creates `storage/app/public` copying media).

- [ ] **Step 2: Write root `.htaccess`** (Laravel front controller + deny: `\.env$`, `\.git`, `\.sql$`, `composer\.(json|lock)$`, `storage/(framework|logs|app/(?!public))`).

- [ ] **Step 3: Write `storage/.htaccess`** (`Deny from all` + `<Files>`/`<IfModule mod_rewrite>` allow only `app/public/`).

- [ ] **Step 4: Run the build** and confirm the tree + sizes:

Run: `bash scripts/build-cpanel-bundle.sh`
Expected: `deploy/cpanel-root/` exists with top-level `index.php`, `.htaccess`, `build/`, `storage/app/public/`, `vendor/`; no `.env` yet in listing (temp added inside script run only when VERIFY=1).

### Task 3: Verification of the bundle

**Files:**
- None new (probe script run in place)

**Interfaces:**
- Consumes: `deploy/cpanel-root/` from Task 2, `test_preview_main` DB.

- [ ] **Step 1: Boot bundle with `php -S`**

Run: `cd deploy/cpanel-root && DB_DATABASE=test_preview_main php -S 127.0.0.1:8090` (after setting temp `.env` `APP_URL=http://127.0.0.1:8090`).

- [ ] **Step 2: Assert positive routes**

Run: `curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8090/` → `200`; `/signin` → `200`; extract an asset URL from `/` HTML and curl it → `200`; extract a real media path from DB (`SELECT path FROM media LIMIT 1`) and curl `/storage/<path>` → `200`.

- [ ] **Step 3: Assert denies**

Run: `curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8090/.env` → not 200; `…/storage/framework/…` → not 200; `…/vendor/…` → not 200.

- [ ] **Step 4: Visual sanity** — headless screenshot of bundle homepage (playwright-core in `.cache/docverify`); verify styled page renders.

### Task 4: Docs

**Files:**
- Modify: `DEPLOY-SHARED-HOSTING.md` (new § "Merged root (no shell) variant")
- Create: `deploy/README-cpanel-root.md`

- [ ] **Step 1: Write `deploy/README-cpanel-root.md`** (upload zip → extract at root → phpMyAdmin import `sql.zip` → copy `.env.example` → `.env` + fill APP_KEY/DB → permissions `bootstrap/cache` + `storage` via File Manager → verify).

- [ ] **Step 2: Append to `DEPLOY-SHARED-HOSTING.md`** a short "no-shell merged root" workflow referencing the README and `sql.zip`.

- [ ] **Step 3: Commit docs + script + gitignore**

```bash
git add scripts/build-cpanel-bundle.sh deploy/README-cpanel-root.md DEPLOY-SHARED-HOSTING.md .gitignore
git commit -m "docs: cPanel merged-root (no-shell) deployment bundle"
```

### Task 5: Zip artifact

**Files:**
- Create: `deploy/Tendaroder-cpanel-ROOT.zip`

- [ ] **Step 1: Strip temp `.env` from bundle** (if present), run `python3 -c` `zipfile` to produce the zip, list contents and count files; assert no `.env`, `.git`, `node_modules` entries.

- [ ] **Step 2: Final report** — zip path, size, and verification summary.

---

## Self-Review notes

- Spec coverage: bundle build (T2), verification incl. denies (T3), docs (T4), zip (T5), dual-layout guard (T1). All spec points mapped.
- Review-focus items each have an explicit test step (T3 Steps 2–3, T1 Step 2).
- Execution method recommended: **Native** — tasks are sequential and tightly coupled to this machine's environment; one session keeps the bundle consistent. Cost of a mistake is a re-run of T3, not a merge conflict.
