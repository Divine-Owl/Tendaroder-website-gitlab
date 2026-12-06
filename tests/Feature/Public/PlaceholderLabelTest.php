<?php

namespace Tests\Feature\Public;

use App\Enums\KontenStatus;
use App\Models\CatalogItem;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The public pages carry no placeholder or sample markers: no "contoh"
 * labels, no `data-placeholder` attributes and no remote stock-photo
 * fallback. A missing picture is still an honest, labelled, self-contained
 * placeholder — never a broken image and never an unlabelled grey box.
 */
class PlaceholderLabelTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_labelled_media_renders_no_contoh_label_and_no_placeholder_attribute(): void
    {
        $labelled = Media::factory()->contoh()->create([
            'alt_text' => 'Tenda roder di halaman acara',
        ]);

        $cleared = Media::factory()->asli()->create([
            'alt_text' => 'Tenda roder di halaman acara',
        ]);

        CatalogItem::factory()->approved()->create([
            'nama' => 'Item dengan foto berlabel',
            'media_id' => $labelled->id,
        ]);

        CatalogItem::factory()->approved()->create([
            'nama' => 'Item dengan foto terverifikasi',
            'media_id' => $cleared->id,
        ]);

        $html = (string) $this->get('/catalogue')->getContent();

        // Neither a labelled nor a cleared picture renders a placeholder label
        // or a placeholder attribute on the shipped public page.
        $this->assertStringNotContainsString('Contoh — ganti dengan data asli', $html);
        $this->assertStringNotContainsString('data-placeholder="contoh"', $html);

        // The pictures themselves and their alt text still render.
        $this->assertTrue(str_contains($html, 'Tenda roder di halaman acara'));
        $this->assertTrue(str_contains($html, 'Item dengan foto berlabel'));
        $this->assertTrue(str_contains($html, 'Item dengan foto terverifikasi'));
    }

    #[Test]
    public function a_cleared_media_renders_no_placeholder_attribute(): void
    {
        $cleared = Media::factory()->asli()->create();

        CatalogItem::factory()->approved()->create([
            'nama' => 'Item tanpa label',
            'media_id' => $cleared->id,
        ]);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertSame(
            0,
            substr_count($html, 'data-placeholder="contoh"'),
            'A cleared picture still carries the placeholder attribute.',
        );
    }

    #[Test]
    public function a_missing_media_is_a_labelled_placeholder_and_not_a_broken_image(): void
    {
        CatalogItem::factory()->approved()->create([
            'nama' => 'Item tanpa foto',
            'media_id' => null,
        ]);

        $html = (string) $this->get('/catalogue')->getContent();

        // The clean, self-contained placeholder names what is missing.
        $this->assertTrue(str_contains($html, 'Belum ada foto'));
        $this->assertTrue(str_contains($html, 'No photo yet'));

        // No placeholder attribute, no broken image and no remote stock photo.
        $this->assertStringNotContainsString('data-placeholder="contoh"', $html);
        $this->assertFalse(str_contains($html, 'src=""'));
        $this->assertStringNotContainsString('images.unsplash.com', $html);
    }

    #[Test]
    public function the_lightbox_panel_renders_no_placeholder_label_or_attribute(): void
    {
        $album = GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Disetujui])
            ->create(['nama_acara' => 'Album berlabel']);

        GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => Media::factory()->contoh()->create()->id,
        ]);

        $html = (string) $this->get('/gallery/'.$album->id)->getContent();

        $panel = strpos($html, 'id="media-');
        $this->assertNotFalse($panel, 'The album has no lightbox panel.');

        $panelHtml = substr($html, $panel);

        $this->assertStringNotContainsString('Materi contoh dari acara.', $panelHtml);
        $this->assertStringNotContainsString('data-placeholder="contoh"', $panelHtml);
    }

    #[Test]
    public function only_approved_content_reaches_the_public_pages(): void
    {
        $pending = Media::factory()->contoh()->create();

        CatalogItem::factory()->state(['status' => KontenStatus::Menunggu])->create([
            'nama' => 'Item yang menunggu persetujuan',
            'media_id' => $pending->id,
        ]);

        $html = (string) $this->get('/catalogue')->getContent();

        $this->assertFalse(str_contains($html, 'Item yang menunggu persetujuan'));
    }
}
