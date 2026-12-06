# Deploy to Shared Hosting — PT Tenda Roder Indonesia

Laravel 13 · PHP ≥ 8.3 · MySQL · database-backed session/cache/queue (no Redis).
This checklist assumes cPanel-style shared hosting.

## 0. No-shell / merged-root variant (document root cannot move)

If your cPanel **restricts the document root** to the account root and you
have **no terminal/SSH** (File Manager only), use the ready-made bundle
instead of the steps below:

- `deploy/Tendaroder-cpanel-ROOT.zip` is already assembled and verified —
  app + vendor + assets + media, with `index.php`/`.htaccess` at the root.
- Follow `deploy/README-cpanel-root.md`: upload, extract, phpMyAdmin-import
  `database/dumps/sql.zip`, fill `.env`, set permissions, select PHP 8.3+.
- No symlinks, no artisan on the host. The media URL stays `/storage/…`.

## 1. Upload & document root
- Upload the project (excluding `node_modules`, `storage/logs/*`, `.git`).
- Point the domain's **document root** at the project's `public/` folder.
  If the host cannot, place `public/` contents at the web root and keep the
  `public/` path only in `index.php`'s `../` references (prefer docroot).

## 2. Permissions
```bash
chmod -R 775 storage bootstrap/cache
chmod 644 public/.htaccess
```

## 3. Production `.env`
- Copy `.env.example` → `.env`; fill `APP_KEY`, `DB_*`, `APP_URL`, `APP_NAME`.
- Generate the app key: `php artisan key:generate --force`.
- Confirm `APP_DEBUG=false` and `APP_ENV=production`.
- Set `SESSION_SECURE_COOKIE=true` (site runs on HTTPS).

## 4. Database (one-time)
```bash
php artisan migrate --force
php artisan db:seed --force     # roles + site settings
php artisan storage:link         # serve uploaded media (public/storage)
```
> If the host has no shell: run a one-off web script that calls
> `Artisan::call('migrate', ['--force' => true])`, then delete it.

## 5. Cache production config
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Run AFTER `.env` is final (config cache freezes env values).

## 6. Background jobs (exports / backups) — cron
Database queue (no Supervisor on shared hosting). Add to cron:
```
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## 7. HTTPS / security
- Force HTTPS via `APP_URL=https://…` and `SESSION_SECURE_COOKIE=true`.
- The app already sends security headers (nosniff, frame-options, referrer),
  and trusted-proxy handling is wired for TLS-terminating proxies.
- Confirm `APP_DEBUG=false` in all environments reachable from the web.
- Remove any development-only account (`prames…` AIO / demo seeders) before
  going live.

## 8. Verify
- `https://your-domain.com/` renders the styled site (no `Laravel` titles).
- Log in as each role; run a backup + an export; confirm media images load.
- `php artisan about` shows `Environment: production`.

## Shared-host gotchas
- Use the host's **PHP 8.3+** selector.
- Ensure `mod_rewrite` + `AllowOverride All` so `public/.htaccess` runs.
- Do NOT run `php artisan serve` (the host's web server handles PHP).
- Keep storage/logs + bootstrap/cache writable; clear `storage/framework/cache`
  if config cache appears stale after an env change.
