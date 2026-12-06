<?php

namespace Tests\Feature\Public;

use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\KontenSitus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The service-area pages (concept/pages/areas.md).
 *
 * The index groups the approved areas under their region headings; an area
 * without an approved body never goes live and its URL answers 404. The
 * per-area page carries exactly one WhatsApp call to action and never a
 * phone number in a heading or a title.
 */
class AreasTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_area_without_approved_content_is_not_in_the_index_and_404s(): void
    {
        $region = $this->region('Jabodetabek inti');

        $live = $this->area($region, 'Jakarta Selatan', 'Konteks lokal untuk sewa tenda roder.');
        $withoutBody = $this->area($region, 'Area Tanpa Isi', '');
        $pending = KontenSitus::factory()->menunggu()->create([
            'jenis' => KontenJenis::Area,
            'parent_id' => $region->id,
            'slug' => 'area-menunggu',
            'judul' => 'Area Menunggu Persetujuan',
            'isi' => 'Isi yang belum disetujui.',
        ]);

        $html = (string) $this->get('/areas')->getContent();

        $this->assertTrue(str_contains($html, 'Jakarta Selatan'));
        $this->assertTrue(str_contains($html, 'Jabodetabek inti'));
        $this->assertFalse(str_contains($html, 'Area Tanpa Isi'));
        $this->assertFalse(str_contains($html, 'Area Menunggu Persetujuan'));

        // The unfinished area answers 404 — not 403, and not a blank page.
        $this->get('/areas/'.$withoutBody->slug)->assertNotFound();
        $this->get('/areas/'.$pending->slug)->assertNotFound();

        // The region heading has no approved body, so it is not a page.
        $this->get('/areas/'.$region->slug)->assertNotFound();

        $this->get('/areas/'.$live->slug)->assertOk();
    }

    #[Test]
    public function an_area_page_has_one_whatsapp_cta_and_no_phone_number_in_a_heading(): void
    {
        $region = $this->region('Jabodetabek inti');
        $area = $this->area($region, 'Jakarta Selatan', 'Konteks lokal untuk sewa tenda roder.');

        $response = $this->get('/areas/'.$area->slug);

        $response->assertOk();

        $html = (string) $response->getContent();

        // Exactly one WhatsApp link, and it carries the prefilled message.
        $this->assertSame(1, substr_count($html, 'wa.me/'));
        $this->assertTrue(str_contains($html, 'wa.me/6281314731956?text='));
        $this->assertTrue(
            str_contains($html, rawurlencode('Halo, saya ingin sewa tenda di Jakarta Selatan')),
            'The WhatsApp message does not name the area.',
        );
        $this->assertTrue(str_contains($html, 'utm_source=area'));

        // No phone number in a heading or in the title.
        preg_match_all('/<h[12][^>]*>(.*?)<\/h[12]>/s', $html, $headings);
        foreach ($headings[1] as $heading) {
            $this->assertFalse(str_contains($heading, '0813'), 'A heading carries the phone number.');
        }

        preg_match('/<title>(.*?)<\/title>/s', $html, $title);
        $this->assertNotEmpty($title[1] ?? '');
        $this->assertFalse(str_contains($title[1], '0813'), 'The title carries the phone number.');
    }

    #[Test]
    public function the_area_page_links_to_the_catalogue_the_gallery_and_its_neighbours(): void
    {
        $region = $this->region('Jabodetabek inti');
        $area = $this->area($region, 'Jakarta Selatan', 'Konteks lokal.');
        $neighbour = $this->area($region, 'Jakarta Timur', 'Konteks lokal timur.');

        $html = (string) $this->get('/areas/'.$area->slug)->getContent();

        $this->assertTrue(str_contains($html, '/catalogue'));
        $this->assertTrue(str_contains($html, '/gallery'));
        $this->assertTrue(str_contains($html, '/areas/'.$neighbour->slug));
    }

    #[Test]
    public function the_index_carries_the_contact_band(): void
    {
        $html = (string) $this->get('/areas')->getContent();

        $this->assertTrue(str_contains($html, 'Area Anda tidak tercantum?'));
        $this->assertTrue(str_contains($html, '/contact'));
    }

    /**
     * A region heading — a `konten_situs` row with no parent and no body.
     */
    private function region(string $judul): KontenSitus
    {
        return KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'parent_id' => null,
            'slug' => str($judul)->slug()->toString(),
            'judul' => $judul,
            'ringkasan' => 'Kelompok wilayah layanan.',
            'isi' => '',
        ]);
    }

    /**
     * An approved area page under its region.
     */
    private function area(KontenSitus $region, string $judul, string $isi): KontenSitus
    {
        return KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'parent_id' => $region->id,
            'slug' => str($judul)->slug()->toString(),
            'judul' => $judul,
            'ringkasan' => 'Ringkasan area layanan.',
            'isi' => $isi,
            'status' => KontenStatus::Disetujui,
        ]);
    }
}
