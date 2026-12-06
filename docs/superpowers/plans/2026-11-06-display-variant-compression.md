# Display-variant image compression — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Every image the site displays is served as a capped-resolution variant generated at upload/replace time, while the untouched original stays on the media disk; a backfill command regenerates today's ~37 MB of oversized catalogue/hero images.

**Architecture:** Approach A (precomputed variant). Upload and replace write one sibling variant file beside the original; `Media::url()` — the single funnel every page reads — prefers the variant and falls back to the original; no schema change (variant existence is file-based). GD does the resize/encode.

**Tech Stack:** Laravel 12, PHP GD (PNG/JPEG/WebP encode + decode),Tailwind v4 token cascade (unchanged), PHPUnit with `Storage::fake('media')`.

**Spec:** `docs/superpowers/specs/2026-11-06-display-variant-compression-design.md`

## Global Constraints

- Caps by folder: `hero` 1080 px, `katalog` 720 px, `og` 1200 px, `galeri`/`promo`/`tentang` 1080 px — long edge, aspect preserved.
- Format policy: `jpg`/`jpeg` source → JPEG q 78; `png`/`webp` source → WebP q 78 (GD keeps alpha); GIF/SVG → no variant, original served.
- Variant naming: sibling file `{stem}-display.{ext}` in the same folder and disk (`media/{folder}/{ulid}-display.{ext}`).
- Decode failure → no variant (log once); `url()` falls back to the original so pages never break.
- The media row keeps recording the **original's** facts (`ukuran`, `lebar`, `tinggi`); the variant is derived, not a second record. No DB migration.
- Upload rules unchanged (10 MB cap, jpg/jpeg/png/webp only — GIF/AVIF already refused at upload).
- GD memory: decode of the largest allowed JPEG fits the host's 128M; `@`-guarded decode returns false instead of 500ing.
- Commit each task; everything stays local on `main`; no pushes.

## Review Focus

- **Variant larger than its folder's cap** (portrait images: the long edge is the *height*): the variant generator must scale so that `max(w, h) ≤ cap`, and the test asserts it for both orientations.
- **Replace with a different extension** (png → jpg): the old `-display.webp` must be deleted, not left as an orphan that `url()` could serve; tested in the replace task.
- **Undecodable/corrupt file on disk**: `hasVariant()` false → `url()` still returns a URL (the original); command skips it without a non-zero exit.
- **GIF/SVG media rows** (impossible via upload, possible via seeded data): no variant attempted, original served.
- **Variant missing at serve time** (file deleted out of band): every consumer of `Media::url()` keeps working via the fallback — the cap on page weight is a best-effort, never a correctness dependency.

---

### Task 1: The variant support class + the `Media::url()` chokepoint

**Files:**
- Create: `app/Support/DisplayVariant.php`
- Modify: `app/Models/Media.php` (adds `variantPath()`, `hasVariant()`, `originalUrl()`; changes `url()`)
- Test: `tests/Feature/Media/DisplayVariantTest.php`

**Interfaces:**
- Produces (used by Tasks 2–4):
  - `App\Support\DisplayVariant::pathFor(Media $media): string` — disk-relative variant path (`media/{folder}/{stem}-display.{ext}`), derived from `$media->path`, same leading-segment convention
  - `App\Support\DisplayVariant::ensure(Media $media): bool` — writes the variant via GD, `false` on decode/encode failure
  - `DisplayVariant::CAPS` — `['hero' => 1080, 'katalog' => 720, 'og' => 1200, 'galeri' => 1080, 'promo' => 1080, 'tentang' => 1080]`
  - `Media::variantPath(): string`, `Media::hasVariant(): bool`, `Media::originalUrl(): string`, and `Media::url()` now prefers the variant

- [ ] **Step 1: Write the failing tests**

```php
// tests/Feature/Media/DisplayVariantTest.php
use App\Enums\MediaFolder;
use App\Models\Media;
use App\Support\DisplayVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisplayVariantTest extends TestCase
{
    use RefreshDatabase;

    private function rowWithImage(MediaFolder $folder, int $w, int $h, string $ext = 'jpg'): Media
    {
        Storage::fake('media');

        $path = 'media/'.$folder->value.'/'.Str::ulid().'.'.$ext;
        Storage::disk('media')->put($path, file_get_contents(
            UploadedFile::fake()->image('tenda.'.$ext, $w, $h)->getPathname()
        ));

        return Media::factory()->create([
            'path' => $path, 'folder' => $folder, 'ekstensi' => $ext,
            'lebar' => $w, 'tinggi' => $h,
        ]);
    }

    public function test_the_url_prefers_the_variant_when_one_exists(): void
    {
        $media = $this->rowWithImage(MediaFolder::Katalog, 2000, 1500);

        $this->assertTrue(DisplayVariant::ensure($media));

        $this->assertNotSame($media->originalUrl(), $media->url());
        $this->assertStringEndsWith('-display.jpg', $media->url());
        $this->assertStringContainsString('/media/katalog/', $media->url());
        // The original is still reachable at its own URL.
        $this->assertStringNotContainsString('-display', $media->originalUrl());
    }

    public function test_the_variant_keeps_the_folder_cap_and_the_aspect(): void
    {
        $portrait = $this->rowWithImage(MediaFolder::Katalog, 1500, 2200); // long edge = height
        $landscape = $this->rowWithImage(MediaFolder::Hero, 3000, 1340);

        DisplayVariant::ensure($portrait);
        DisplayVariant::ensure($landscape);

        [$pw, $ph] = getimagesize(Storage::disk('media')->path($portrait->variantPath()));
        [$lw, $lh] = getimagesize(Storage::disk('media')->path($landscape->variantPath()));

        $this->assertLessThanOrEqual(720, max($pw, $ph));   // katalog cap
        $this->assertSame(1500 / 2200, $pw / $ph, 'The portrait aspect did not survive.');
        $this->assertLessThanOrEqual(1080, max($lw, $lh)); // hero cap
        $this->assertSame(3000 / 1340, $lw / $lh, 'The landscape aspect did not survive.');
    }

    public function test_a_png_source_becomes_webp_jpg_stays_jpg(): void
    {
        $png = $this->rowWithImage(MediaFolder::Galeri, 1200, 900, 'png');
        $jpg = $this->rowWithImage(MediaFolder::Galeri, 1200, 900, 'jpg');

        DisplayVariant::ensure($png);
        DisplayVariant::ensure($jpg);

        $this->assertStringEndsWith('-display.webp', $png->variantPath());
        $this->assertStringEndsWith('-display.jpg', $jpg->variantPath());
    }

    public function test_the_url_falls_back_to_the_original_when_no_variant_exists(): void
    {
        $media = $this->rowWithImage(MediaFolder::Katalog, 2000, 1500);

        $this->assertFalse($media->hasVariant());
        $this->assertSame($media->originalUrl(), $media->url());
    }

    public function test_an_undecodable_file_serves_the_original_and_ensure_fails(): void
    {
        Storage::fake('media');
        $path = 'media/hero/'.Str::ulid().'.jpg';
        Storage::disk('media')->put($path, 'not an image at all');
        $media = Media::factory()->create(['path' => $path, 'folder' => MediaFolder::Hero, 'ekstensi' => 'jpg']);

        $this->assertFalse(DisplayVariant::ensure($media));
        $this->assertFalse($media->hasVariant());
        $this->assertSame($media->originalUrl(), $media->url());
    }

    public function test_gif_rows_get_no_variant(): void
    {
        Storage::fake('media');
        $path = 'media/galeri/'.Str::ulid().'.gif';
        Storage::disk('media')->put($path, file_get_contents(
            UploadedFile::fake()->image('t.gif', 400, 300)->getPathname()
        ));
        $media = Media::factory()->create(['path' => $path, 'folder' => MediaFolder::Galeri, 'ekstensi' => 'gif']);

        $this->assertFalse(DisplayVariant::ensure($media));
        $this->assertSame($media->originalUrl(), $media->url());
    }
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --filter=DisplayVariantTest`
Expected: FAIL — `Class App\Support\DisplayVariant not found` / undefined methods on `Media`.

- [ ] **Step 3: Implement `app/Support/DisplayVariant.php`**

Signature: `final class DisplayVariant` with the three members named in Interfaces. One line on the body: decode with `@imagecreatefromstring(file_get_contents($disk->path($media->path)))`; when `max(w,h) > cap`, scale with `imagecopyresampled` into a canvas of `cap`-proportional dimensions (factor `= cap / max(w,h)`); encode with `imagejpeg($dst, $target, 78)` for jpg sources and `imagewebp($dst, $target, 78)` for png/webp; `@`-guard everything, return `false` on any failure or when the extension is not in `['jpg','jpeg','png','webp']`. Delete nothing here (Task 2 owns replace).

- [ ] **Step 4: Implement the `Media` methods**

`variantPath()` → `DisplayVariant::pathFor($this)`; `hasVariant()` → `Storage::disk('media')->exists($this->variantPath())`; `originalUrl()` → the current `url()` body (the leading-`media/` normalization); `url()` → `hasVariant() ? $this->variantUrl() : $this->originalUrl()`, where `variantUrl()` normalizes `variantPath()` exactly as `originalUrl()` normalizes `path()` (keep the normalization in one private helper both call).

- [ ] **Step 5: Run the tests to verify they pass**

Run: `php artisan test --filter=DisplayVariantTest`
Expected: PASS, 6 tests.

- [ ] **Step 6: Commit**

```bash
git add app/Support/DisplayVariant.php app/Models/Media.php tests/Feature/Media/DisplayVariantTest.php
git commit -m "feat: display-variant image compression — Media::url() prefers the capped variant"
```

---

### Task 2: Upload and replace write the variant

**Files:**
- Modify: `app/Http/Controllers/WebManager/MediaController.php` (`store` after the DB transaction, `replace` after the file move)
- Test: `tests/Feature/WebManager/MediaUploadTest.php`

**Interfaces:**
- Consumes: `DisplayVariant::ensure(Media $media): bool`, `Media::variantPath(): string` (Task 1).

- [ ] **Step 1: Write the failing tests**

In `MediaUploadTest`, add to the existing successful-upload test and a new one:

```php
public function test_an_upload_also_writes_a_display_variant(): void
{
    Storage::fake('media');

    $this->actingAs($this->webManager())->post(route('admin.media.store'), [
        'berkas' => UploadedFile::fake()->image('tenda.jpg', 2400, 1600),
        'alt_text' => 'Teks alt',
        'folder' => MediaFolder::Hero->value,
    ]);

    $media = Media::query()->sole();

    $this->assertTrue($media->hasVariant());
    $this->assertStringEndsWith('-display.jpg', $media->url());

    [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
    $this->assertLessThanOrEqual(1080, max($w, $h)); // hero cap
}

public function test_replacing_the_picture_rewrites_the_display_variant(): void
{
    Storage::fake('media');

    $this->actingAs($this->webManager())->post(route('admin.media.store'), [
        'berkas' => UploadedFile::fake()->image('tenda.png', 2000, 1500),
        'alt_text' => 'Teks alt',
        'folder' => MediaFolder::Katalog->value,
    ]);

    $media = Media::query()->sole();
    $oldVariant = $media->variantPath();
    $this->assertStringEndsWith('-display.webp', $oldVariant);

    // Replace with a jpg: the stale webp variant must not survive.
    $this->actingAs($this->webManager())->post(route('admin.media.replace', $media), [
        'berkas' => UploadedFile::fake()->image('tenda-baru.jpg', 1600, 2000),
        'alt_text' => 'Teks alt baru',
    ]);

    $media->refresh();

    $this->assertFalse(Storage::disk('media')->exists($oldVariant), 'The stale variant was left behind.');
    $this->assertTrue($media->hasVariant());
    $this->assertStringEndsWith('-display.jpg', $media->variantPath());

    [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
    $this->assertLessThanOrEqual(720, max($w, $h)); // katalog cap
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --filter=MediaUploadTest`
Expected: FAIL on the two new tests (`hasVariant` false after upload).

- [ ] **Step 3: Call `DisplayVariant::ensure` in `store` and `replace`**

In `store`: after the `DB::transaction` that creates the row, call `DisplayVariant::ensure($media)` — the file write is transactionless (same pattern as the upload itself), so a variant failure must not fail the upload: wrap in a `try/catch (\Throwable)` that logs and continues.
In `replace`: after `$disk->move($temporaryPath, $media->path)` succeeds and **before** the audit transaction, delete any existing variant (`if ($disk->exists($variant)) $disk->delete($variant)`) — the extension may change between versions — then after the row updates, `DisplayVariant::ensure($media)` under the same `try/catch` policy.

- [ ] **Step 4: Run the tests to verify they pass**

Run: `php artisan test --filter=MediaUploadTest` → PASS. Then `php artisan test` → full suite green (1017 baseline + the new tests).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/WebManager/MediaController.php tests/Feature/WebManager/MediaUploadTest.php
git commit -m "feat: uploads and replacements write a display variant"
```

---

### Task 3: The backfill command `media:display-variants`

**Files:**
- Create: `app/Console/Commands/DisplayVariantsCommand.php` (auto-registered, `Signature: 'media:display-variants {--force}'`; the existing `tendaroder:create-owner` shows the house style)
- Test: `tests/Feature/Console/DisplayVariantsCommandTest.php`

**Interfaces:**
- Consumes: `DisplayVariant::ensure()`, `Media::hasVariant()`, `Media::variantPath()` (Task 1).

- [ ] **Step 1: Write the failing tests**

```php
class DisplayVariantsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_backfill_writes_missing_variants(): void
    {
        Storage::fake('media');
        // two rows without variants (create as in Task 1's helper)
        $a = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        $b = $this->rowWithImage(MediaFolder::Katalog, 1400, 1800, 'png');

        $this->artisan('media:display-variants')->assertSuccessful();

        $this->assertTrue($a->refresh()->hasVariant());
        $this->assertTrue($b->refresh()->hasVariant());
    }

    public function test_force_rebuilds_existing_variants(): void
    {
        Storage::fake('media');
        $media = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        DisplayVariant::ensure($media);
        $this->assertTrue($media->hasVariant());

        $this->artisan('media:display-variants', ['--force' => true])->assertSuccessful();

        $this->assertTrue($media->refresh()->hasVariant());
        $this->assertFileExists(Storage::disk('media')->path($media->variantPath()));
    }

    public function test_rows_that_cannot_be_decoded_are_skipped_without_failing(): void
    {
        Storage::fake('media');
        $bad = $this->rowWithImage(MediaFolder::Hero, 2200, 1240);
        Storage::disk('media')->put($bad->path, 'corrupt');

        $this->artisan('media:display-variants')->assertSuccessful();

        $this->assertFalse($bad->refresh()->hasVariant());
    }
}
```

(Shared row-creating helper copied from Task 1's test, or extracted to a small trait both files use — builder's call.)

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --filter=DisplayVariantsCommandTest`
Expected: FAIL — command not found.

- [ ] **Step 3: Implement the command**

Signature `media:display-variants {--force}`; handle: query `Media::where('jenis', 'gambar')` (chunked), skip rows where `hasVariant()` and not `--force`, delete an existing variant under `--force` before `ensure()`, count `written`/`skipped`/`failed`, print a bilingual one-liner (`'{n} varias ditulis…' / '{n} variants written…'` — follow `CreateOwnerCommand`'s output style). No exceptions for a failed `ensure()` — count it.

- [ ] **Step 4: Run the tests to verify they pass**

Run: `php artisan test --filter=DisplayVariantsCommandTest` → PASS; then the full suite.

- [ ] **Step 5: Commit**

```bash
git add app/Console/Commands/DisplayVariantsCommand.php tests/Feature/Console/DisplayVariantsCommandTest.php
git commit -m "feat: media:display-variants backfill command"
```

---

### Task 4: "Original" link, live-data backfill, exports, docs

**Files:**
- Modify: `resources/views/web-manager/media/show.blade.php` (detail block near the size/dimension rows)
- Test: extend `tests/Feature/WebManager/MediaLibraryTest.php`
- Modify (data only): the `test_preview_main` DB via the command
- Rebuild: `database/dumps/sql.zip`, `deploy/Tendaroder-cpanel-ROOT.zip`

**Interfaces:**
- Consumes: `Media::originalUrl()` (Task 1), `media:display-variants` (Task 3).

- [ ] **Step 1: Write the failing test**

```php
public function test_the_detail_screen_links_the_untouched_original(): void
{
    Storage::fake('media');

    // Same shape as this file's existing rows (see line ~37): factory row,
    // real file at its path.
    $media = Media::factory()->create(['folder' => MediaFolder::Katalog, 'ekstensi' => 'jpg']);
    Storage::disk('media')->put($media->path, file_get_contents(
        UploadedFile::fake()->image('tenda.jpg', 2000, 1500)->getPathname()
    ));
    DisplayVariant::ensure($media);

    $response = $this->actingAs($this->webManager())->get(route('admin.media.show', $media));

    $response->assertOk();
    $response->assertSee($media->originalUrl());
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=MediaLibraryTest`
Expected: FAIL — the original URL is not on the page.

- [ ] **Step 3: Add the link to the show screen**

In the detail block beside the size/dimension rows: a text link `Berkas asli / Original file →` pointing at `{{ $media->originalUrl() }}`, `target="_blank"`, the same 13px uppercase hairline style as the row's other values. (Sited on the detail screen, not the grid tile: the tile is a compact card and this is a file fact.)

- [ ] **Step 4: Run to verify it passes, then the full suite**

Run: `php artisan test --filter=MediaLibraryTest` → PASS; `php artisan test` → whole suite green.

- [ ] **Step 5: Backfill the live preview DB**

Run: `DB_DATABASE=test_preview_main php artisan media:display-variants --force`
Expected: a one-line summary with `written: 14` (or the then-current count of `gambar` rows).

- [ ] **Step 6: Verify the page weight dropped, live**

Against the running preview server (`http://127.0.0.1:8001`): confirm `/` and `/catalogue` render, and their `<img>` sources now end in `-display.jpg`/`-display.webp`; with Chromium (`/home/ahmadprames/.cache/ms-playwright/chromium-1248/chrome-linux64/chrome --headless --screenshot ...`), screenshot the catalogue page and check the combined image payload is under ~1.5 MB (use `curl` to sum `Content-Length` of the referenced images).

- [ ] **Step 7: Rebuild exports**

```bash
# sql.zip from test_preview_main (same mysqldump command as previous exports)
bash scripts/build-cpanel-bundle.sh
# production .env overrides into deploy/cpanel-root as before
# zip deploy/cpanel-root → deploy/Tendaroder-cpanel-ROOT.zip
```
Verify the zip: integrity ok, `install.sql` present, `storage/app/public/media` contains the `-display.*` variants.

- [ ] **Step 8: Commit + docs**

```bash
git add resources/views/web-manager/media/show.blade.php tests/Feature/WebManager/MediaLibraryTest.php docs/superpowers/specs/2026-11-06-display-variant-compression-design.md docs/superpowers/plans/2026-11-06-display-variant-compression.md
git commit -m "feat: media detail links the original; live preview backfilled, exports rebuilt"
```

- [ ] **Step 9: Report**

Summarize: the new page weight for `/` and `/catalogue`, the command output, what stays unpushed, and one caveat — the variants live in the bundle and `sql.zip`, so a host re-deploy also ships them.
