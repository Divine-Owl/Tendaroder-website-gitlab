<?php

namespace Tests\Feature\Public;

use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\SettingGroup;
use App\Models\CatalogItem;
use App\Models\Media;
use App\Models\Promotion;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The home page — the nine sections of `concept/04-public-site.md:21-57`.
 *
 * The page is one vertical scroll: the hero, the promotion band, the
 * catalogue preview, the about band, the labelled "trusted by" band, the
 * capabilities, the quote rail and the booking call, then the footer. This
 * file locks that order, the band's absence when nothing runs, and the three
 * devices the page may never carry — a slider, an autoplaying video, a
 * countdown.
 */
class HomeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_renders_the_nine_sections_in_order(): void
    {
        $this->promo()->create();
        CatalogItem::factory()->approved()->count(3)->create();
        Testimonial::factory()->count(3)->state(['status' => KontenStatus::Disetujui])->create();

        $response = $this->get('/');

        $response->assertOk();

        $html = (string) $response->getContent();
        $sections = [
            'hero',
            'promotions',
            'catalogue',
            'about',
            'trusted-by',
            'capabilities',
            'testimonials',
            'booking-cta',
            'footer',
        ];

        $previous = -1;

        foreach ($sections as $section) {
            $position = strpos($html, 'data-section="'.$section.'"');

            $this->assertTrue(
                $position !== false,
                'The home page does not carry the section "'.$section.'".',
            );
            $this->assertTrue(
                $position > $previous,
                'The section "'.$section.'" is out of the specification\'s order.',
            );

            $previous = $position;
        }

        // The footer's first line is the Pamphlet tagline.
        $this->assertTrue(str_contains($html, 'Setiap acara punya cerita.'));
    }

    #[Test]
    public function it_hides_the_promotion_band_when_no_promotion_runs(): void
    {
        $this->promo()->ended()->create();

        $response = $this->get('/');

        $response->assertOk();
        $this->assertFalse(str_contains((string) $response->getContent(), 'data-section="promotions"'));
    }

    #[Test]
    public function it_shows_the_promotion_band_when_a_promotion_runs(): void
    {
        $this->promo()->create(['judul' => 'Promo bulan tanpa deals']);

        $response = $this->get('/');

        $response->assertOk();
        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, 'data-section="promotions"'));
        $this->assertTrue(str_contains($html, 'Promo bulan tanpa deals'));
    }

    #[Test]
    public function the_home_page_carries_the_og_share_image_when_it_is_set(): void
    {
        $media = Media::factory()->create(['folder' => MediaFolder::Og]);
        SiteSetting::put('seo.gambar_media_id', $media->id, SettingGroup::Seo);

        $response = $this->get('/');

        $response->assertOk();

        $html = (string) $response->getContent();

        $this->assertTrue(str_contains($html, 'og:image'));
        $this->assertTrue(str_contains($html, $media->url()));
        $this->assertTrue(str_contains($html, 'twitter:card'));
        $this->assertTrue(str_contains($html, 'summary_large_image'));
    }

    #[Test]
    public function the_home_page_has_no_og_image_when_the_setting_is_unset(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $this->assertFalse(str_contains((string) $response->getContent(), 'og:image'));
    }

    #[Test]
    public function the_header_theme_toggle_is_one_icon_that_mirrors_the_current_theme(): void
    {
        // Light pages show the sun and offer dark.
        $html = (string) $this->get('/')->getContent();

        $this->assertStringContainsString('data-theme-toggle', $html);
        $this->assertStringContainsString('<circle cx="12" cy="12" r="4"/>', $html, 'The light theme does not show the sun.');
        $this->assertStringContainsString(route('theme.set', ['theme' => 'dark']), $html, 'The toggle does not offer the dark theme.');
        $this->assertStringNotContainsString('M21 12.79A9 9 0 1 1 11.21 3', $html, 'The light theme shows the moon.');

        // Dark pages show the moon and offer light.
        $html = (string) $this->withCookie('tendaroder-theme', 'dark')->get('/')->getContent();

        $this->assertStringContainsString('M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z', $html, 'The dark theme does not show the moon.');
        $this->assertStringContainsString(route('theme.set', ['theme' => 'light']), $html, 'The toggle does not offer the light theme.');
    }

    #[Test]
    public function the_quote_rail_shows_one_quote_and_moves_by_link(): void
    {
        Testimonial::factory()->state(['status' => KontenStatus::Disetujui])->create([
            'kutipan' => 'Kutipan yang pertama',
            'pemberi' => 'Sari',
            'konteks' => 'HRD',
            'urutan' => 1,
        ]);
        Testimonial::factory()->state(['status' => KontenStatus::Disetujui])->create([
            'kutipan' => 'Kutipan yang kedua',
            'pemberi' => 'Budi',
            'konteks' => 'Organizer',
            'urutan' => 2,
        ]);
        Testimonial::factory()->state(['status' => KontenStatus::Disetujui])->create([
            'kutipan' => 'Kutipan yang ketiga',
            'pemberi' => 'Dewi',
            'konteks' => 'Pengusaha',
            'urutan' => 3,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = (string) $response->getContent();
        $this->assertTrue(str_contains($html, '01 / 03'));
        $this->assertTrue(str_contains($html, 'Kutipan yang pertama'));
        $this->assertFalse(str_contains($html, 'Kutipan yang kedua'));
        $this->assertFalse(str_contains($html, 'Kutipan yang ketiga'));

        $second = $this->get('/?quote=2');
        $second->assertOk();

        $secondHtml = (string) $second->getContent();
        $this->assertTrue(str_contains($secondHtml, 'Kutipan yang kedua'));
        $this->assertFalse(str_contains($secondHtml, 'Kutipan yang pertama'));
        $this->assertTrue(str_contains($secondHtml, '02 / 03'));

        // The rail is a URL state, not a script: the page carries no inline
        // script (the asset tag @vite writes is a module with a `src`).
        $this->assertFalse((bool) preg_match('/<script(?!\s[^>]*src=)/', $html));
    }

    #[Test]
    public function it_carries_no_forbidden_device(): void
    {
        $this->promo()->create();
        CatalogItem::factory()->approved()->count(3)->create();
        Testimonial::factory()->count(3)->state(['status' => KontenStatus::Disetujui])->create();

        $html = (string) $this->get('/')->getContent();

        foreach (['slider', 'autoplay', 'countdown'] as $device) {
            $this->assertFalse(
                str_contains($html, $device),
                'The home page carries the forbidden device "'.$device.'".',
            );
        }

        // No placeholder link: every link points at a route that exists. The
        // one exception is the skip link, which targets the page's own main
        // landmark (`#konten`), not a dead anchor.
        preg_match_all('/href="#([^"]*)"/', $html, $anchorMatches);

        foreach ($anchorMatches[1] as $target) {
            $this->assertSame(
                'konten',
                $target,
                'The home page carries an anchor link that is not the skip link.',
            );
        }
    }

    /**
     * An approved promotion — the public pages read the approved rows only.
     */
    private function promo(): Factory
    {
        return Promotion::factory()->state([
            'status' => KontenStatus::Disetujui,
        ]);
    }
}
