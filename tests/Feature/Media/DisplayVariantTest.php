<?php

namespace Tests\Feature\Media;

use App\Enums\MediaFolder;
use App\Models\Media;
use App\Support\DisplayVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesMediaRows;
use Tests\TestCase;

class DisplayVariantTest extends TestCase
{
    use CreatesMediaRows;
    use RefreshDatabase;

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

        // The long edge fills the folder's cap exactly; the aspect survives
        // within ±1px of rounding.
        $this->assertSame(720, max($pw, $ph), 'The portrait long edge did not fill the katalog cap.');
        $this->assertEqualsWithDelta(1500 / 2200, $pw / $ph, 0.02, 'The portrait aspect did not survive.');
        $this->assertSame(1080, max($lw, $lh), 'The landscape long edge did not fill the hero cap.');
        $this->assertEqualsWithDelta(3000 / 1340, $lw / $lh, 0.02, 'The landscape aspect did not survive.');
    }

    public function test_a_low_gcd_source_above_the_cap_scales_to_the_cap(): void
    {
        // 1601×1200 is coprime (gcd 1); the reduced long edge exceeds the cap,
        // which used to make the dimension factor truncate to zero.
        $media = $this->rowWithImage(MediaFolder::Katalog, 1601, 1200);

        $this->assertTrue(DisplayVariant::ensure($media));

        [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
        $this->assertSame(720, max($w, $h));
        $this->assertEqualsWithDelta(1601 / 1200, $w / $h, 0.02);
    }

    public function test_an_image_within_the_cap_keeps_its_dimensions(): void
    {
        $media = $this->rowWithImage(MediaFolder::Katalog, 500, 400);

        $this->assertTrue(DisplayVariant::ensure($media));

        [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
        $this->assertSame([500, 400], [$w, $h]);
    }

    public function test_a_webp_source_produces_a_webp_variant_at_the_cap(): void
    {
        $media = $this->rowWithImage(MediaFolder::Katalog, 1200, 900, 'webp');

        $this->assertTrue(DisplayVariant::ensure($media));
        $this->assertStringEndsWith('-display.webp', $media->variantPath());

        [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
        $this->assertSame(720, max($w, $h));
    }

    public function test_the_og_promo_and_tentang_caps_are_applied(): void
    {
        $cases = [
            [MediaFolder::Og, 1200],
            [MediaFolder::Promo, 1080],
            [MediaFolder::Tentang, 1080],
        ];

        foreach ($cases as [$folder, $cap]) {
            $media = $this->rowWithImage($folder, 2000, 1000);

            $this->assertTrue(DisplayVariant::ensure($media), 'Variant generation failed for '.$folder->value);

            [$w, $h] = getimagesize(Storage::disk('media')->path($media->variantPath()));
            $this->assertSame($cap, max($w, $h), 'The '.$folder->value.' cap was not applied.');
        }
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

    public function test_the_public_url_is_the_route_prefix_plus_the_disk_relative_path(): void
    {
        // The stream route `/media/{path}` resolves the captured tail against
        // the media disk's root, so the public URL is the row's path under the
        // route prefix — verbatim, nothing stripped (ruling: url() concat).
        $media = $this->rowWithImage(MediaFolder::Katalog, 2000, 1500);

        $this->assertSame('/media/'.$media->path, $media->originalUrl());
        $this->assertSame('/media/'.$media->variantPath(), $media->variantUrl());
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
        $gif = UploadedFile::fake()->image('t.gif', 400, 300);
        Storage::disk('media')->put($path, file_get_contents($gif->getPathname()));
        $media = Media::factory()->create(['path' => $path, 'folder' => MediaFolder::Galeri, 'ekstensi' => 'gif']);

        $this->assertFalse(DisplayVariant::ensure($media));
        $this->assertSame($media->originalUrl(), $media->url());
    }
}
