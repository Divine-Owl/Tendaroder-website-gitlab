<?php

namespace Tests\Feature\Public;

use App\Enums\JenisAcara;
use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\CatalogItem;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\KebutuhanEvent;
use App\Models\KontenSitus;
use App\Models\Promotion;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

/**
 * The static pages of the public register — the legal trio, how it works,
 * the FAQ, about, promotions, testimonials and contact.
 *
 * Every one of them answers a guest, the three legal pages carry the
 * "contoh" label their specification demands, and the contact page's
 * WhatsApp is the primary action.
 */
class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_public_page_answers_a_guest(): void
    {
        foreach ($this->publicPages() as $url) {
            $response = $this->get($url);

            $response->assertOk('The public page '.$url.' does not answer a guest.');
            $this->assertFalse($response->isRedirection(), 'The public page '.$url.' redirects.');
        }
    }

    /**
     * The link rule — a view may only call `route()` for a route that
     * exists. This walks the rendered HTML of every public page and proves
     * that each of its links is answered by a registered route.
     */
    #[Test]
    public function every_internal_link_points_at_a_registered_route(): void
    {
        foreach ($this->publicPages() as $url) {
            $response = $this->get($url);

            // A view that calls a route that does not exist renders a 500,
            // so the page must answer before its links are read.
            $response->assertOk('The public page '.$url.' does not answer a guest.');

            $html = (string) $response->getContent();

            preg_match_all('/<a\b[^>]*\bhref="([^"]*)"/i', $html, $matches);

            $internal = 0;

            foreach ($matches[1] as $href) {
                $path = $this->internalPath($href);

                if ($path === null) {
                    continue;
                }

                $internal++;

                $this->assertTrue(
                    $this->isRegistered($path),
                    'The public page '.$url.' links to "'.$href.'", which no registered route answers.',
                );
            }

            $this->assertGreaterThan(
                0,
                $internal,
                'The public page '.$url.' carries no internal link at all — the crawl would prove nothing.',
            );
        }
    }

    #[Test]
    public function the_terms_privacy_and_permits_pages_carry_the_placeholder_label(): void
    {
        // The legal documents are DB-backed (owner decision 2026-11-09):
        // until the Owner/Manager writes a body, terms and privacy show a
        // neutral unpublished state rather than placeholder prose. The
        // permits page keeps its own content.
        $labels = [
            '/terms' => 'Dokumen belum diterbitkan.',
            '/privacy' => 'Dokumen belum diterbitkan.',
            '/permits' => 'Dokumen legalitas akan dilampirkan di sini.',
        ];

        foreach ($labels as $url => $label) {
            $response = $this->get($url);

            $response->assertOk();

            $html = (string) $response->getContent();
            $this->assertTrue(
                str_contains($html, $label),
                'The page '.$url.' carries no expected state label.',
            );
        }
    }

    #[Test]
    public function the_permits_table_prints_a_placeholder_number_and_never_a_nine_digit_one(): void
    {
        $html = (string) $this->get('/permits')->getContent();

        $this->assertTrue(str_contains($html, 'Akta Pendirian'));
        $this->assertTrue(str_contains($html, 'NIB'));
        $this->assertTrue(str_contains($html, 'NPWP'));

        // The number is a placeholder — never a nine-digit one.
        $this->assertFalse(
            preg_match('/\b\d{9}\b/', $html) === 1,
            'The permits table prints a fabricated nine-digit number.',
        );
        $this->assertTrue(str_contains($html, 'Berlaku'));
    }

    #[Test]
    public function the_contact_page_makes_whatsapp_the_primary_action_and_leaves_the_social_channels_unlinked(): void
    {
        $html = (string) $this->get('/contact')->getContent();

        $this->assertTrue(str_contains($html, 'https://wa.me/6281314731956'));
        $this->assertTrue(str_contains($html, 'tendaroderindonesia.id@gmail.com'));
        $this->assertTrue(str_contains($html, 'Jl. Mustika Jaya'));

        // The social channels are an honest "coming soon" placeholder, never
        // a fake link.
        $this->assertTrue(str_contains($html, 'Segera hadir'));
        $this->assertFalse(str_contains($html, 'instagram.com'));
        $this->assertFalse(str_contains($html, 'tiktok.com'));
    }

    #[Test]
    public function the_promotions_page_marks_an_ended_promotion_and_keeps_it_listed(): void
    {
        Promotion::factory()->state(['status' => KontenStatus::Disetujui])->ended()->create([
            'judul' => 'Promo yang sudah berakhir',
        ]);

        Promotion::factory()->state(['status' => KontenStatus::Disetujui])->active()->create([
            'judul' => 'Promo yang sedang berjalan',
        ]);

        $html = (string) $this->get('/promotions')->getContent();

        $this->assertTrue(str_contains($html, 'Promo yang sudah berakhir'));
        $this->assertTrue(str_contains($html, 'Berakhir'));
        $this->assertTrue(str_contains($html, 'Promo yang sedang berjalan'));
        $this->assertTrue(str_contains($html, 'Aktif'));
    }

    #[Test]
    public function the_testimonials_page_lists_the_approved_quotes(): void
    {
        Testimonial::factory()->state(['status' => KontenStatus::Disetujui])->create([
            'kutipan' => 'Kutipan yang disetujui',
            'pemberi' => 'Sari',
            'konteks' => 'HRD',
        ]);

        Testimonial::factory()->state(['status' => KontenStatus::Menunggu])->create([
            'kutipan' => 'Kutipan yang belum disetujui',
        ]);

        $html = (string) $this->get('/testimonials')->getContent();

        $this->assertTrue(str_contains($html, 'Kutipan yang disetujui'));
        $this->assertFalse(str_contains($html, 'Kutipan yang belum disetujui'));
    }

    #[Test]
    public function the_about_page_states_the_founding_year_and_links_to_the_legal_and_contact_pages(): void
    {
        $html = (string) $this->get('/about')->getContent();

        $this->assertTrue(str_contains($html, '2023'));
        $this->assertTrue(str_contains($html, '/permits'));
        $this->assertTrue(str_contains($html, '/contact'));
    }

    #[Test]
    public function the_how_and_faq_pages_carry_the_nine_step_process_and_the_questions(): void
    {
        $how = (string) $this->get('/how')->getContent();
        $this->assertTrue(str_contains($how, 'Permintaan event'));
        $this->assertTrue(str_contains($how, 'Pencatatan data event'));
        $this->assertTrue(str_contains($how, 'Perencanaan event'));
        $this->assertTrue(str_contains($how, 'Menentukan kebutuhan event'));
        $this->assertTrue(str_contains($how, 'Menentukan vendor'));
        $this->assertTrue(str_contains($how, 'Persiapan event'));
        $this->assertTrue(str_contains($how, 'Pelaksanaan event'));
        $this->assertTrue(str_contains($how, 'Monitoring event'));
        $this->assertTrue(str_contains($how, 'Event selesai'));

        $faq = (string) $this->get('/faq')->getContent();
        $this->assertTrue(str_contains($faq, 'Bagaimana cara memesan?'));
        $this->assertTrue(str_contains($faq, 'Apakah harga katalog final?'));
        $this->assertTrue(str_contains($faq, 'Daerah mana yang dilayani?'));
        $this->assertTrue(str_contains($faq, 'Bagaimana data event dicatat dan dipantau?'));
        $this->assertTrue(str_contains($faq, 'Bagaimana vendor dipilih dan dicatat?'));
        $this->assertTrue(str_contains($faq, 'Apakah anggaran dibandingkan dengan realisasi?'));
        $this->assertTrue(str_contains($faq, 'Bagaimana saya melacak pemesanan saya?'));
    }

    #[Test]
    public function the_blog_index_carries_no_sidebar_and_no_archive(): void
    {
        $article = KontenSitus::factory()->artikel(JenisArtikel::Panduan)->create([
            'judul' => 'Panduan yang disetujui',
        ]);

        $html = (string) $this->get('/blog')->getContent();

        $this->assertTrue(str_contains($html, 'Panduan yang disetujui'));
        $this->assertFalse(str_contains($html, 'Komentar'));
        $this->assertFalse(str_contains($html, 'Arsip artikel'));
    }

    /**
     * The seventeen public pages, with the fixtures the detail pages need.
     *
     * The fixtures are the richest state each page can render: an approved
     * item, an active promotion, three approved quotes, a recorded event
     * with its album and its case study, and two approved areas — so the
     * crawl sees every link the pages can print.
     */
    private function publicPages(): array
    {
        CatalogItem::factory()->approved()->create([
            'nama' => 'Tenda Bazar',
        ]);

        Promotion::factory()->state(['status' => KontenStatus::Disetujui])->active()->create([
            'judul' => 'Promo bulan tanpa deals',
        ]);

        Testimonial::factory()->state(['status' => KontenStatus::Disetujui])->count(3)->create();

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi 2026',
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
                'jenis_acara' => JenisAcara::Bazaar,
            ]);

        $area = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'judul' => 'Jakarta Selatan',
            'isi' => 'Konteks lokal untuk sewa tenda roder di Jakarta Selatan.',
        ]);

        // The second area is the first one's neighbour: the area page links
        // to the other areas of its region.
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-timur',
            'judul' => 'Jakarta Timur',
            'isi' => 'Konteks lokal untuk sewa tenda roder di Jakarta Timur.',
        ]);

        $article = KontenSitus::factory()->artikel(JenisArtikel::StudiKasus)->create([
            'slug' => 'panduan-memilih-tenda',
            'judul' => 'Panduan Memilih Tenda',
            'isi' => 'Isi panduan yang disetujui.',
            'event_id' => $event->id,
        ]);

        return [
            '/',
            '/catalogue',
            '/gallery',
            '/gallery/'.$album->id,
            '/about',
            '/promotions',
            '/testimonials',
            '/contact',
            '/terms',
            '/privacy',
            '/permits',
            '/how',
            '/faq',
            '/areas',
            '/areas/'.$area->slug,
            '/blog',
            '/blog/'.$article->slug,
        ];
    }

    /**
     * The path an href points at — null when the href is not one: a
     * fragment (the lightbox's own `:target` anchors), a mail or telephone
     * link, or an address on another host.
     */
    private function internalPath(string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5));

        if ($href === '' || str_starts_with($href, '#')) {
            return null;
        }

        if (preg_match('#^([a-z][a-z0-9+.\-]*):#i', $href, $scheme) === 1) {
            if (! in_array(strtolower($scheme[1]), ['http', 'https'], true)) {
                return null;
            }

            $host = parse_url($href, PHP_URL_HOST);
            $path = parse_url($href, PHP_URL_PATH);

            if ($host !== $this->appHost() || ! is_string($path) || $path === '') {
                return null;
            }

            return $path;
        }

        // A path of this site: the query and the fragment are not the route.
        $path = explode('#', $href, 2)[0];
        $path = explode('?', $path, 2)[0];

        if ($path === '') {
            return null;
        }

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }

    /**
     * Whether a registered route answers the path.
     */
    private function isRegistered(string $path): bool
    {
        try {
            Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return false;
        }

        return true;
    }

    /**
     * The host this site answers on.
     */
    private function appHost(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($host) ? $host : null;
    }
}
