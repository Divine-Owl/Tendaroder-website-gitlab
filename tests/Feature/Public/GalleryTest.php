<?php

namespace Tests\Feature\Public;

use App\Enums\EventVendorStatus;
use App\Enums\JenisAcara;
use App\Enums\KontenStatus;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\KebutuhanEvent;
use App\Models\Media;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The portfolio gallery (concept/pages/gallery.md).
 *
 * The index reads approved albums only and narrows by the event type; the
 * album plate reads the items of the recorded event, or prints the typed
 * caption of a stand-alone album. An album that the Owner has not approved
 * answers 404 — the gallery never shows a row the governance does not.
 */
class GalleryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_shows_the_approved_albums_only(): void
    {
        $approved = GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Disetujui])
            ->create(['nama_acara' => 'Album yang disetujui']);

        $pending = GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Menunggu])
            ->create(['nama_acara' => 'Album yang menunggu']);

        $draft = GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Draf])
            ->create(['nama_acara' => 'Album draf']);

        $response = $this->get('/gallery');

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Album yang disetujui'));
        $this->assertFalse(str_contains($html, 'Album yang menunggu'));
        $this->assertFalse(str_contains($html, 'Album draf'));

        // The detail URL of an unapproved album answers 404, not 403.
        $this->get('/gallery/'.$pending->id)->assertNotFound();
        $this->get('/gallery/'.$draft->id)->assertNotFound();
        $this->get('/gallery/'.$approved->id)->assertOk();
    }

    #[Test]
    public function the_filter_narrows_and_an_unknown_value_falls_back_to_all(): void
    {
        GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Disetujui])
            ->create([
                'nama_acara' => 'Album bazar',
                'jenis_acara' => JenisAcara::Bazaar,
            ]);

        GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Disetujui])
            ->create([
                'nama_acara' => 'Album wisuda',
                'jenis_acara' => JenisAcara::KhitananSunatan,
            ]);

        $narrowed = $this->get('/gallery?jenis=bazaar');
        $narrowed->assertOk();

        $html = (string) $narrowed->getContent();
        $this->assertTrue(str_contains($html, 'Album bazar'));
        $this->assertFalse(str_contains($html, 'Album wisuda'));

        // An unknown value falls back to every album — never an error.
        $unknown = $this->get('/gallery?jenis=tidak-ada');
        $unknown->assertOk();

        $unknownHtml = (string) $unknown->getContent();
        $this->assertTrue(str_contains($unknownHtml, 'Album bazar'));
        $this->assertTrue(str_contains($unknownHtml, 'Album wisuda'));
    }

    #[Test]
    public function it_says_so_when_the_gallery_is_empty(): void
    {
        $response = $this->get('/gallery');

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Belum ada dokumentasi yang tayang.'));
        $this->assertTrue(str_contains($html, '/contact'));
    }

    #[Test]
    public function an_album_lists_the_items_of_its_recorded_event(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Roder 4x6',
            'jumlah' => 12,
        ]);

        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Sound System',
            'jumlah' => 2,
        ]);

        $album = GalleryAlbum::factory()
            ->recorded()
            ->state(['status' => KontenStatus::Disetujui])
            ->create([
                'event_id' => $event->id,
                'jenis_acara' => JenisAcara::RapatPerusahaan,
            ]);

        $response = $this->get('/gallery/'.$album->id);

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Seminar Teknologi'));
        $this->assertTrue(str_contains($html, 'Tenda Roder 4x6'));
        $this->assertTrue(str_contains($html, 'Sound System'));
        $this->assertTrue(str_contains($html, '12'));
    }

    #[Test]
    public function an_album_lists_the_suppliers_of_its_recorded_event(): void
    {
        $event = Event::factory()->create(['nama_event' => 'Seminar Teknologi']);

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Roder 4x6',
            'jumlah' => 12,
        ]);

        // Two approved suppliers of the need, and one pending (must not show):
        // the gallery plate names the approved suppliers of each need.
        $approvedA = Vendor::factory()->create(['nama_vendor' => 'CV Maju Jaya']);
        $approvedB = Vendor::factory()->create(['nama_vendor' => 'PT Sejahtera']);
        $pending = Vendor::factory()->create(['nama_vendor' => 'CV Belum Disetujui']);

        EventVendor::factory()->create([
            'event_id' => $event->id,
            'kebutuhan_event_id' => $need->id,
            'vendor_id' => $approvedA->id,
            'status_vendor' => EventVendorStatus::Disetujui,
        ]);
        EventVendor::factory()->create([
            'event_id' => $event->id,
            'kebutuhan_event_id' => $need->id,
            'vendor_id' => $approvedB->id,
            'status_vendor' => EventVendorStatus::Disetujui,
        ]);
        EventVendor::factory()->create([
            'event_id' => $event->id,
            'kebutuhan_event_id' => $need->id,
            'vendor_id' => $pending->id,
            'status_vendor' => EventVendorStatus::MenungguPersetujuan,
        ]);

        $album = GalleryAlbum::factory()
            ->recorded()
            ->state(['status' => KontenStatus::Disetujui])
            ->create(['event_id' => $event->id]);

        $response = $this->get('/gallery/'.$album->id);

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'CV Maju Jaya'), 'The approved supplier is not named.');
        $this->assertTrue(str_contains($html, 'PT Sejahtera'), 'The second approved supplier is not named.');
        $this->assertTrue(! str_contains($html, 'CV Belum Disetujui'), 'A pending supplier is wrongly named.');
    }

    #[Test]
    public function a_stand_alone_album_prints_its_typed_caption(): void
    {
        $album = GalleryAlbum::factory()
            ->standalone()
            ->state(['status' => KontenStatus::Disetujui])
            ->create([
                'nama_acara' => 'Acara Lama Sebelum Sistem',
                'keterangan' => 'Dokumentasi acara yang tercatat manual.',
            ]);

        $response = $this->get('/gallery/'.$album->id);

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Acara Lama Sebelum Sistem'));
        $this->assertTrue(str_contains($html, 'Dokumentasi acara yang tercatat manual.'));
        $this->assertTrue(str_contains($html, 'Dokumentasi mandiri dari acara ini.'));
    }

    #[Test]
    public function the_lightbox_is_a_target_anchor_and_not_a_script(): void
    {
        $album = GalleryAlbum::factory()
            ->state(['status' => KontenStatus::Disetujui])
            ->create(['nama_acara' => 'Album dengan frame']);

        // The lightbox is rendered per frame, so the album needs one.
        GalleryAlbumMedia::factory()->create([
            'gallery_album_id' => $album->id,
            'media_id' => Media::factory()->create()->id,
        ]);

        $response = $this->get('/gallery/'.$album->id);

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertFalse((bool) preg_match('/<script(?!\s[^>]*src=)/', $html));
        $this->assertTrue(str_contains($html, 'target:flex'));

        // The thumbnail is the anchor that opens the panel.
        $this->assertTrue(str_contains($html, 'href="#media-'));
    }
}
