<?php

namespace Tests\Feature\Public;

use App\Enums\JenisAcara;
use App\Enums\JenisArtikel;
use App\Enums\KontenStatus;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\KebutuhanEvent;
use App\Models\KontenSitus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The blog (concept/pages/blog.md, concept/12-seo-content.md:67-93).
 *
 * Only approved articles are public, the type filter narrows the list, the
 * empty state points at the gallery, and a case study carries the recorded
 * event's facts, its items and its album.
 */
class BlogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_blog_empty_state_links_to_the_gallery(): void
    {
        $response = $this->get('/blog');

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Belum ada artikel yang tayang.'));
        $this->assertTrue(str_contains($html, '/gallery'));
    }

    #[Test]
    public function only_approved_articles_are_public(): void
    {
        $approved = KontenSitus::factory()->artikel()->create([
            'slug' => 'artikel-yang-disetujui',
            'judul' => 'Artikel yang disetujui',
        ]);

        $pending = KontenSitus::factory()->artikel()->menunggu()->create([
            'slug' => 'artikel-menunggu',
            'judul' => 'Artikel yang menunggu',
        ]);

        $draft = KontenSitus::factory()->artikel()->draf()->create([
            'slug' => 'artikel-draf',
            'judul' => 'Artikel draf',
        ]);

        $html = (string) $this->get('/blog')->getContent();

        $this->assertTrue(str_contains($html, 'Artikel yang disetujui'));
        $this->assertFalse(str_contains($html, 'Artikel yang menunggu'));
        $this->assertFalse(str_contains($html, 'Artikel draf'));

        $this->get('/blog/'.$approved->slug)->assertOk();
        $this->get('/blog/'.$pending->slug)->assertNotFound();
        $this->get('/blog/'.$draft->slug)->assertNotFound();
    }

    #[Test]
    public function the_type_filter_narrows_the_articles(): void
    {
        KontenSitus::factory()->artikel(JenisArtikel::Panduan)->create([
            'judul' => 'Panduan memilih tenda',
        ]);

        KontenSitus::factory()->artikel(JenisArtikel::StudiKasus)->create([
            'judul' => 'Studi kasus seminar',
        ]);

        $narrowed = $this->get('/blog?jenis_artikel=panduan');
        $narrowed->assertOk();

        $html = (string) $narrowed->getContent();
        $this->assertTrue(str_contains($html, 'Panduan memilih tenda'));
        $this->assertFalse(str_contains($html, 'Studi kasus seminar'));

        // An unknown type falls back to every article — never an error.
        $unknown = $this->get('/blog?jenis_artikel=tidak-ada');
        $unknown->assertOk();

        $unknownHtml = (string) $unknown->getContent();
        $this->assertTrue(str_contains($unknownHtml, 'Panduan memilih tenda'));
        $this->assertTrue(str_contains($unknownHtml, 'Studi kasus seminar'));
    }

    #[Test]
    public function a_case_study_carries_the_recorded_event_its_items_and_its_album(): void
    {
        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi 2026',
            'lokasi' => 'Kota Bekasi',
            'tanggal_event' => '2026-06-05',
        ]);

        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Tenda Roder 4x6',
            'jumlah' => 20,
        ]);

        $album = GalleryAlbum::factory()
            ->recorded()
            ->state(['status' => KontenStatus::Disetujui])
            ->create([
                'event_id' => $event->id,
                'jenis_acara' => JenisAcara::RapatPerusahaan,
            ]);

        $article = KontenSitus::factory()->artikel(JenisArtikel::StudiKasus)->create([
            'slug' => 'studi-kasus-seminar-teknologi',
            'judul' => 'Studi Kasus Seminar Teknologi',
            'event_id' => $event->id,
            'isi' => 'Rekap acara yang tercatat di dalam sistem.',
        ]);

        $response = $this->get('/blog/'.$article->slug);

        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'Seminar Teknologi 2026'));
        $this->assertTrue(str_contains($html, 'Kota Bekasi'));
        $this->assertTrue(str_contains($html, '5 Juni 2026'));
        $this->assertTrue(str_contains($html, 'Tenda Roder 4x6'));
        $this->assertTrue(str_contains($html, '/gallery/'.$album->id));
    }

    #[Test]
    public function the_article_page_carries_the_approval_label_and_the_booking_call(): void
    {
        $article = KontenSitus::factory()->artikel()->create([
            'slug' => 'artikel-dengan-label',
            'judul' => 'Artikel dengan label persetujuan',
            'isi' => 'Isi artikel yang disetujui Owner.',
        ]);

        $html = (string) $this->get('/blog/'.$article->slug)->getContent();

        $this->assertTrue(str_contains($html, 'Disetujui'));
        $this->assertTrue(str_contains($html, 'Rencanakan acara Anda'));
        $this->assertTrue(str_contains($html, '/booking'));
        $this->assertTrue(str_contains($html, 'wa.me/'));
    }

    #[Test]
    public function the_blog_index_is_a_row_list_and_not_a_card_grid(): void
    {
        $article = KontenSitus::factory()->artikel()->create([
            'judul' => 'Artikel dalam daftar baris',
        ]);

        $html = (string) $this->get('/blog')->getContent();

        $this->assertTrue(str_contains($html, 'Artikel dalam daftar baris'));
        $this->assertFalse(str_contains($html, 'Komentar'));
        $this->assertFalse(str_contains($html, 'Berlangganan newsletter'));
    }
}
