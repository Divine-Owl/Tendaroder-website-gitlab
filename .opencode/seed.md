# Tendaroder — state seed

## Current
- main head `4b5f5ee` (local only, nothing pushed). Feature: display-variant image compression COMPLETE — final review Approved for merge (SDD ledger `.superpowers/sdd/2026-11-06-display-variant-compression/progress.md`).
- Suite: 1030 pass / 4 skipped. Commit chain 3a2e095..4b5f5ee (6 commits): variant support, zero-dims fix, upload/replace writes, backfill command, detail "Original" link, url() concat fix.
- Warm Sand recolor `3a2e095` also unpushed on main. Design branches `design/editorial-gallery` (head 4681436) and `design/studio-grid` (head ffa0cfd) cut from 206f1d2, await user pick.

## Locked decisions
- URL contract: `Media::url()` = `/media/` + row path verbatim (no strip); stream route resolves the tail against the media disk root. Regression test pins it.
- Demo dataset normalized: all media rows disk-relative (`media/{folder}/…`, files under storage/app/public/media/media/…); 27/27 rows variant-ed; page payloads / = 279KB, /catalogue = 186KB, /gallery = 266KB (was ~47MB / ~39MB / 3×404).
- Caps: hero 1080, katalog 720, og 1200, galeri/promo/tentang 1080; jpg→JPEG q78, png/webp→WebP q78; GIF/SVG no variant; `{stem}-display.{ext}` sibling; no DB migration.

## Open
- Production deploy: bundle ready (build script patched a888bdd, .env.example only, zip 133MB). Checklist delivered to user: backup DB → delete stale single-tree media dirs {hero,katalog,og} → extract bundle → run install.php. TRAP: must delete stale dirs or B1 serves 14MB originals instead of variants. Awaiting user execution.
- Caveat for re-deploy: bundle ships a copy of the repo .env (APP_URL→8090, DEMO_AUTO_LOGIN=true) — extracting over the live tree overwrites the live .env; install.php re-imports the demo dump (destructive if live DB holds data beyond the demo set — verified it's the same dataset).
- Pending user decisions: production deploy mechanism; push main to GitLab?; "Original" link on grid too?

## Key files
- app/Support/DisplayVariant.php, app/Models/Media.php (url/variant), app/Console/Commands/DisplayVariantsCommand.php, app/Http/Controllers/WebManager/MediaController.php:store/replace
- tests: DisplayVariantTest, MediaUploadTest, MediaLibraryTest, Console/DisplayVariantsCommandTest; trait tests/Concerns/CreatesMediaRows
- scripts/build-cpanel-bundle.sh; deploy/Tendaroder-cpanel-ROOT.zip; database/dumps/sql.zip
