#!/usr/bin/env bash
# build-cpanel-bundle.sh — assemble deploy/cpanel-root/ (Laravel merged-root
# bundle for cPanel w/o shell: docroot = app root, no symlinks).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$ROOT/deploy/cpanel-root"
# The demo database that carries the seeded content (users, events,
# catalogue, gallery, orders, audit). The repo .env points at an empty
# scratch DB, so the source must be explicit.
DB_NAME="${DEMO_DB:-test_preview_main}"

EXCLUDES=(
  --exclude=.git
  --exclude=.github
  --exclude=.gitlab-ci.yml
  --exclude=.integrity
  --exclude=.impeccable
  --exclude=node_modules
  --exclude=.env
  --exclude=*.zip
  --exclude=Tendaroder-main-cpanel.zip
  --exclude=Tendaroder.zip
  --exclude=vendor.zip
  --exclude=Catalogue
  --exclude=docs
  --exclude=.superpowers
  --exclude=deploy
  --exclude=storage/logs
  --exclude=storage/app/*            # re-add only public below
  --exclude=storage/framework/cache/data
  --exclude=.cache
  --exclude=vendor/vendor
  --exclude=/public                  # merged root: assets already moved up
  # --- dev/config/docs bloat (review F4) ---
  --exclude=concept
  --exclude=/Report.md
  --exclude=/AGENTS.md
  --exclude=/CHANGELOG.md
  --exclude=/DEPLOY-SHARED-HOSTING.md
  --exclude=/Pamphlet.md
  --exclude=/PRODUCT.md
  --exclude=/cj_bf.txt
  --exclude=/ev-live.html
  --exclude=/now2.html
  --exclude=/package.json
  --exclude=/package-lock.json
  --exclude=/vite.config.js
  --exclude=/phpunit.xml
  --exclude=tests
  --exclude=scripts
  --exclude=.opencode
  --exclude=.worktrees
  --exclude=.commandcode
  --exclude=/README.md
)

rm -rf "$DEST"
mkdir -p "$DEST"

# 1) app code (whole tree minus excludes)
if command -v rsync >/dev/null; then
  rsync -a "${EXCLUDES[@]}" "$ROOT/" "$DEST/"
else
  cp -a "$ROOT/." "$DEST/"
  for ex in "${EXCLUDES[@]}"; do
    ex="${ex#--exclude=}"
    find "$DEST" -path "$DEST/$ex" -prune -exec rm -rf {} + 2>/dev/null || true
  done
fi

# 2) public assets move up to root (favicon, img, build — NOT the storage symlink)
for entry in "$ROOT/public/"*; do
  [ "$(basename "$entry")" = "storage" ] && continue
  cp -a "$entry" "$DEST/"
done

# 3) media-only storage dir (no symlink): storage/app/public
mkdir -p "$DEST/storage/app/public"
if [ -d "$ROOT/storage/app/public" ]; then
  cp -a "$ROOT/storage/app/public/." "$DEST/storage/app/public/"
fi

# 4) writable framework dirs that must exist
mkdir -p "$DEST/bootstrap/cache" "$DEST/storage/framework/{sessions,views,cache}" "$DEST/storage/logs"

# 5) security .htaccess files (root + storage)
cp "$ROOT/deploy/cpanel-root-htaccess.txt" "$DEST/.htaccess"
cp "$ROOT/deploy/cpanel-storage-htaccess.txt" "$DEST/storage/.htaccess"

# 6) one-shot web installer + plain SQL it imports (no routines/triggers,
#     so the installer's simple ';'-splitter is safe)
cp "$ROOT/deploy/install.php" "$DEST/install.php"
if [ ! -f "$ROOT/.env" ]; then
  echo "error: $ROOT/.env is required to dump $DB_NAME" >&2
  exit 1
fi
mkdir -p "$DEST/database/dumps"
export MYSQL_PWD="$(grep -E '^DB_PASSWORD=' "$ROOT/.env" | head -1 | cut -d= -f2-)"
DBUSER="$(grep -E '^DB_USERNAME=' "$ROOT/.env" | head -1 | cut -d= -f2-)"
mysqldump --no-tablespaces --single-transaction --default-character-set=utf8mb4 \
  -u "$DBUSER" -h 127.0.0.1 -P 3306 "$DB_NAME" > "$DEST/database/dumps/install.sql"

# 7) demo login shortcuts are Laravel routes (routes/web.php), not root files —
#     nothing to copy here.

# 8) config template only: the bundle ships .env.example, never the repo .env
#    (deploy rule: a shared-host bundle must not carry dev credentials, the
#    ngrok APP_URL, DEMO_AUTO_LOGIN, or any machine-local DB password; the
#    installer writes the host's real values from the form at install time).
cp "$ROOT/.env.example" "$DEST/.env.example"

echo "bundle ready: $DEST"
du -sh "$DEST"
