# 2026-11-06 — Display-variant image compression (design)

## Intent & why

Every image the website *displays* is a capped-resolution variant generated
at upload time, while the original file is kept untouched on the media disk.
Today the `/media/{path}` route streams the original — so the catalogue page
ships ~37 MB (three 10–14 MB PNGs) and the page is slow to render. The
originals stay available (the media library, audit, and any future export
keep referring to them).

## Goals

- On upload (`store`) and overwrite (`replace`): store the original as today,
  plus one **display variant** (capped long edge, re-encoded) beside it.
- `Media::url()` — the single funnel every page uses — serves the variant
  when it exists, falling back to the original.
- The original stays at its own URL (media library "original" link), and the
  media row keeps recording the original's size/dimensions.
- A backfill artisan command regenerates variants for the ~14 existing rows
  (this is what fixes the too-big catalogue/hero images today).
- Suite green on `main`; deploy exports rebuilt.

## Non-goals / anti-goals

- No BLOB storage in MySQL (approach C, rejected 2026-11-06).
- No per-request resize at serve time (approach B, rejected: CPU cost on a
  shared cPanel host with no shell).
- No changes to upload size limits (10 MB cap stays), no new dependencies
  (GD is compiled in).
- No variant management UI, no per-image quality knobs — one global policy.

## Constraints

- GD only (PNG/JPEG/WebP/AVIF/GIF decode + encode; no Imagick).
- Shared host memory limits: decode of the largest allowed JPEG (~12 MP)
  fits in 128M; a decode failure must degrade to serving the original, not
  500 the page.
- Replace flow overwrites the file in place and must regenerate the variant
  on the same request.
- `.env`'s media disk and the `/media/{path}` stream route are unchanged;
  variants live as sibling files so the existing route resolution keeps
  working (`media/{folder}/{ulid}-display.jpg` resolves on both bases).
- Media row fact columns (`ukuran`, `lebar`, `tinggi`) keep describing the
  **original** — the variant is derived, not a second record.

## Approach (chosen: A — precomputed variant)

Upload/replace writes: original (unchanged) + variant. Serving reads the
variant via `Media::url()`. Cost is one-time at upload; serving stays a
static file.

Rejected: B (on-the-fly resize, per-request CPU + cache invalidation),
C (DB blobs, bloats MySQL and contradicts the file-on-disk design).

## Policy (owner-set caps for hero/catalogue; the rest are my call)

- **Caps by display role** — one variant per row, sized by its media folder
  (the folder already encodes where the image is shown):
  - `hero` → **1080 px** long edge (owner spec; full-width 21/9 hero)
  - `katalog` → **720 px** long edge (owner spec; 3-up 4/5 cards ~480 px)
  - `og` → **1200 px** (the one image social crawlers fetch off-site)
  - `galeri`, `promo`, `tentang` → **1080 px** (3/2 frames at ~620 px/column)
  - Aspect preserved; cap applies to the long edge.
- **Format:** no alpha → JPEG q 78; alpha (PNG transparency) → WebP q 78
  (GD encodes WebP, browsers ≥96% support); GIF → variant skipped, original
  served (animation preserved). SVG is not a raster — untouched.
- **Naming/path:** sibling file, `{ulid}-display.{ext}` in the same folder.
- **Decode failure → no variant** (log once): the URL falls back to the
  original so the page still renders.
- **Backfill command** `media:display-variants [--force]` regenerates every
  `gambar` row missing a variant; `--force` rebuilds all.
- **URL contract (added 2026-11-07, from live verification): the public URL
  is `/media/` + the row's disk-relative path, verbatim — nothing stripped.**
  The stream route `/media/{path}` resolves the captured tail against the
  media disk's root, so stripping a leading `media/` breaks every
  store-convention row (`media/{folder}/…`, files under
  `storage/app/public/media/media/{folder}/…`) and only accidentally works
  for legacy double-segment rows via the route's second base. Live-verified
  on the preview DB: before the fix the gallery rendered three 404s;
  after it, all images serve through their variant URLs.
- **Data normalization (added 2026-11-07):** the seeded media table held two
  incompatible path conventions — store rows (`media/{folder}/…`, disk
  relative) and legacy import rows (`media/media/{folder}/…`, whose files
  sat at `storage/app/public/media/{folder}/…`). No file-based feature can
  reach the legacy rows; 27 MB of genuine catalogue PNGs (10–14 MB each)
  were unreachable that way. The fix: move the five single-tree files into
  `media/{folder}/…` and normalize every `media/media/…` path to
  `media/…` — the demo dataset now has one disk-relative convention, every
  row's `hasVariant()`/`ensure()` resolves, and the backfill covers 27/27.

## What's left to the builder

- `Media::variantPath()` + `url()` resolution change (one place).
- The folder→cap map (1080 hero / 720 katalog / 1200 og / 1080 galeri,
  promo, tentang) lives with the `MediaFolder` enum (or its support class),
  so one place names every tier.
- `MediaController::store`/`replace` call a small `DisplayVariant` support
  class (GD resize/encode, written under the same transactionless file-write
  pattern as the upload itself).
- `media:display-variants` command.
- Media library grid: an "Original" link opening the original URL.
- Tests: variant created on upload; `url()` prefers it; replace regenerates;
  backfill creates/`--force` rebuilds; fallback when no variant.
- Run the backfill against the preview DB (fixes today's big images);
  rebuild `sql.zip` + the cPanel bundle (they carry media files).
