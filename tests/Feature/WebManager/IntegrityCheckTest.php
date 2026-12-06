<?php

namespace Tests\Feature\WebManager;

use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\IntegrityChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The three integrity checks (concept/pages/web-manager.md:154-155).
 *
 * The checks read the site's own data: the media without alt text, the
 * internal links that point nowhere, and the published pages without an
 * English half. Each returns a count and at most ten rows; the screen that
 * shows them is the one the Web Manager follows.
 */
class IntegrityCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_without_alt_are_listed(): void
    {
        // The two shapes the check must catch: no alt text at all, and an
        // empty string.
        $tanpa = Media::factory()->tanpaAlt()->create(['nama' => 'tanpa-alt.jpg']);
        $kosong = Media::factory()->create(['nama' => 'alt-kosong.jpg', 'alt_text' => '']);

        // The healthy row is not listed.
        $sehat = Media::factory()->create(['nama' => 'sehat.jpg', 'alt_text' => 'Tenda di halaman acara']);

        // A soft-deleted row is out of scope.
        $dihapus = Media::factory()->tanpaAlt()->create();
        $dihapus->delete();

        $hasil = IntegrityChecker::mediaTanpaAlt();

        $this->assertSame(2, $hasil['jumlah'], 'The check did not count both rows without alt text.');
        $this->assertCount(2, $hasil['baris']);

        $ids = $hasil['baris']->pluck('id');

        $this->assertTrue($ids->contains($tanpa->id));
        $this->assertTrue($ids->contains($kosong->id));
        $this->assertFalse($ids->contains($sehat->id), 'A row with alt text was listed.');
        $this->assertFalse($ids->contains($dihapus->id), 'A soft-deleted row was listed.');
    }

    public function test_a_broken_internal_link_is_listed_and_a_valid_one_is_not(): void
    {
        // The published content URL.
        KontenSitus::factory()->create([
            'slug' => 'halaman-terbit',
            'status' => KontenStatus::Disetujui,
        ]);

        // The old URL still works.
        SiteSetting::put('seo.redirects', ['/lama' => '/baru'], SettingGroup::Seo);

        $halaman = KontenSitus::factory()->create([
            'slug' => 'pembawa-tautan',
            'status' => KontenStatus::Disetujui,
            'isi' => implode(' ', [
                '<a href="/areas/halaman-terbit">Terbit</a>',
                '<a href="/about">Statis</a>',
                '<a href="/lama">Pengalihan</a>',
                '<a href="/media/media/hero/abc.jpg">Media</a>',
                '<a href="/tidak-ada">Hilang</a>',
            ]),
            'isi_en' => null,
        ]);

        $hasil = IntegrityChecker::tautanRusak();

        $this->assertSame(1, $hasil['jumlah'], 'The check did not find exactly the one broken link.');
        $this->assertCount(1, $hasil['baris']);

        $broken = $hasil['baris'][0];

        $this->assertSame('/tidak-ada', $broken['tautan']);
        $this->assertSame('tidak dikenal', $broken['sebab']);
        $this->assertSame($halaman->id, $broken['konten_id']);
    }

    public function test_a_link_to_a_draft_or_missing_content_is_broken(): void
    {
        // A draft: the row exists, but it does not publish its URL.
        $draf = KontenSitus::factory()->artikel()->draf()->create(['slug' => 'artikel-draf']);

        $this->assertSame('/blog/artikel-draf', $draf->url());

        $halaman = KontenSitus::factory()->create([
            'slug' => 'pembawa-tautan',
            'isi' => '<a href="/blog/artikel-draf">Draf</a><a href="/blog/tidak-ada">Hilang</a>',
        ]);

        $hasil = IntegrityChecker::tautanRusak();

        $this->assertSame(2, $hasil['jumlah'], 'The check did not find both unpublished targets.');
        $this->assertCount(2, $hasil['baris']);

        $this->assertSame(
            ['konten belum terbit', 'konten belum terbit'],
            array_column($hasil['baris'], 'sebab'),
        );

        $this->assertSame(
            ['/blog/artikel-draf', '/blog/tidak-ada'],
            array_column($hasil['baris'], 'tautan'),
        );

        $this->assertSame($halaman->id, $hasil['baris'][0]['konten_id']);
    }

    public function test_pages_missing_a_translation_are_listed(): void
    {
        // The two shapes the check must catch: no English title, no English
        // body.
        $tanpaJudul = KontenSitus::factory()->create([
            'judul_en' => '',
            'isi_en' => 'The English body is here.',
        ]);

        $tanpaIsi = KontenSitus::factory()->create([
            'judul_en' => 'The English title',
            'isi_en' => '',
        ]);

        // The translated page is not listed.
        $sehat = KontenSitus::factory()->berbahasaInggris()->create();

        // A draft needs no translation: the sitemap does not publish it.
        $draf = KontenSitus::factory()->draf()->create([
            'judul_en' => null,
            'isi_en' => null,
        ]);

        $hasil = IntegrityChecker::tanpaTerjemahan();

        $this->assertSame(2, $hasil['jumlah'], 'The check did not count both pages without a translation.');
        $this->assertCount(2, $hasil['baris']);

        $ids = $hasil['baris']->pluck('id');

        $this->assertTrue($ids->contains($tanpaJudul->id));
        $this->assertTrue($ids->contains($tanpaIsi->id));
        $this->assertFalse($ids->contains($sehat->id), 'A translated page was listed.');
        $this->assertFalse($ids->contains($draf->id), 'A draft was listed.');
    }

    public function test_the_maintenance_screen_renders_the_three_checks(): void
    {
        $webManager = $this->webManager();

        // A clean database: every block says there is nothing to report.
        $bersih = $this->actingAs($webManager)->get(route('admin.maintenance.index'));

        $bersih->assertOk();

        $html = $bersih->getContent();

        $this->assertStringContainsString('Belum ada media tanpa alt text.', $html);
        $this->assertStringContainsString('Tidak ada tautan rusak.', $html);
        $this->assertStringContainsString('Semua halaman sudah diterjemahkan.', $html);
        $this->assertStringContainsString('Tidak ada masalah.', $html);

        // Now one problem in each block.
        $media = Media::factory()->tanpaAlt()->create();

        $konten = KontenSitus::factory()->berbahasaInggris()->create([
            'slug' => 'pembawa-tautan',
            'isi' => '<a href="/tidak-ada"> Rusak </a>',
        ]);

        $tanpaTerjemahan = KontenSitus::factory()->create([
            'judul_en' => '',
            'isi_en' => '',
        ]);

        $bermasalah = $this->actingAs($webManager)->get(route('admin.maintenance.index'));

        $bermasalah->assertOk();

        $html = $bermasalah->getContent();

        $this->assertMatchesRegularExpression(
            '/Media tanpa alt text<\/p>.*?<p[^>]*>1<\/p>/s',
            $html,
            'The media block does not carry its count.',
        );

        $this->assertMatchesRegularExpression(
            '/Tautan rusak<\/p>.*?<p[^>]*>1<\/p>/s',
            $html,
            'The broken-link block does not carry its count.',
        );

        $this->assertMatchesRegularExpression(
            '/Halaman tanpa terjemahan<\/p>.*?<p[^>]*>1<\/p>/s',
            $html,
            'The translation block does not carry its count.',
        );

        // Every row links to the screen that fixes it.
        $this->assertStringContainsString(
            'href="'.route('admin.media.show', $media).'"',
            $html,
            'The media without alt text is not linked.',
        );

        $this->assertStringContainsString(
            'href="'.route('admin.content.show', $konten).'"',
            $html,
            'The broken link is not linked to its page.',
        );

        $this->assertStringContainsString(
            'href="'.route('admin.content.show', $tanpaTerjemahan).'"',
            $html,
            'The page without a translation is not linked.',
        );
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
