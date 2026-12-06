<?php

namespace Tests\Feature\Public;

use App\Http\Controllers\Public\PageController;
use App\Models\SiteLegalDocument;
use App\Support\LegalStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The DB-backed public legal pages (owner decision 2026-11-09): a published
 * document renders its stored title and body in the request's locale, and an
 * unpublished document renders a neutral state instead of placeholder copy.
 */
class LegalPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_published_terms_doc_renders_its_stored_title_and_body_in_the_request_locale(): void
    {
        SiteLegalDocument::create([
            'doc_type' => 'terms',
            'title_id' => 'Syarat tersimpan',
            'title_en' => 'Stored terms',
            'body_id' => 'Isi dokumen dalam bahasa Indonesia.',
            'body_en' => 'The stored body in English.',
        ]);

        // Indonesian is the default locale.
        $id = (string) $this->get('/terms')->getContent();
        $this->assertTrue(str_contains($id, 'Syarat tersimpan'));
        $this->assertTrue(str_contains($id, 'Isi dokumen dalam bahasa Indonesia.'));
        $this->assertFalse(str_contains($id, 'The stored body in English.'));

        // The English locale reads the English side.
        $en = (string) $this->withCookie('tendaroder-locale', 'en')->get('/terms')->getContent();
        $this->assertTrue(str_contains($en, 'Stored terms'));
        $this->assertTrue(str_contains($en, 'The stored body in English.'));
        $this->assertFalse(str_contains($en, 'Isi dokumen dalam bahasa Indonesia.'));
    }

    #[Test]
    public function an_unpublished_doc_renders_the_neutral_state_and_no_placeholder_term_text(): void
    {
        // No document rows exist, so the terms page is unpublished.
        $html = (string) $this->get('/terms')->getContent();

        $this->assertTrue(str_contains($html, 'Dokumen belum diterbitkan.'));
        $this->assertFalse(str_contains($html, 'Ketentuan lengkap'));
        $this->assertFalse(str_contains($html, 'Cakupan layanan'));
        $this->assertFalse(str_contains($html, 'Proses pemesanan'));
    }

    #[Test]
    public function the_license_page_shows_the_neutral_state_when_unpublished(): void
    {
        // No public route exists yet, so the controller is invoked directly.
        $html = app(PageController::class)->license(new Request())->render();

        $this->assertTrue(str_contains($html, 'Dokumen belum diterbitkan.'));
        $this->assertTrue(str_contains($html, 'Lisensi'));
        $this->assertFalse(str_contains($html, 'Dokumen legalitas'));
    }

    #[Test]
    public function a_long_published_doc_renders_as_paragraphs(): void
    {
        SiteLegalDocument::create([
            'doc_type' => 'privacy',
            'body_id' => "Paragraf pertama.\n\nParagraf kedua.",
        ]);

        $html = (string) $this->get('/privacy')->getContent();

        $this->assertTrue(str_contains($html, 'Paragraf pertama.'));
        $this->assertTrue(str_contains($html, 'Paragraf kedua.'));
        // The blank line splits the body into two <p> elements.
        $this->assertSame(2, substr_count($html, '<p class="text-base leading-[1.6] whitespace-pre-line">'));
    }

    #[Test]
    public function legal_status_is_pending_until_all_three_docs_are_published(): void
    {
        $this->assertTrue(LegalStatus::isPending());

        $this->publish('terms');
        $this->assertTrue(LegalStatus::isPending());

        $this->publish('privacy');
        $this->assertTrue(LegalStatus::isPending());

        $this->publish('license');
        $this->assertFalse(LegalStatus::isPending());
    }

    /**
     * Create a published document of the given type.
     */
    private function publish(string $docType): void
    {
        SiteLegalDocument::create([
            'doc_type' => $docType,
            'body_id' => 'Isi '.$docType,
        ]);
    }
}
