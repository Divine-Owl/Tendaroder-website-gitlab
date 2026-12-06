<?php

namespace Tests\Feature\WebManager;

use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\KontenSitus;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Sitemap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The sitemap and robots.txt (concept/12-seo-content.md:95-117).
 *
 * The sitemap enumerates the static pages and the **approved** content rows
 * (ruling R12), so it is correct today and grows by itself when the public
 * pages arrive. `robots.txt` is served by the application, not by a static
 * file: the Web Manager owns it (concept/pages/web-manager.md:28-29).
 */
class SitemapRobotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sitemap_lists_the_static_pages_and_the_approved_content(): void
    {
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
            'status' => KontenStatus::Disetujui,
        ]);

        KontenSitus::factory()->artikel()->create([
            'slug' => 'panduan-memilih-tenda',
            'status' => KontenStatus::Disetujui,
        ]);

        KontenSitus::factory()->draf()->create(['slug' => 'halaman-draf']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();

        $this->assertStringContainsString(
            'application/xml',
            (string) $response->headers->get('Content-Type'),
            'The sitemap is not served as XML.',
        );

        $xml = (string) $response->getContent();

        // The nine static pages.
        foreach (Sitemap::STATIC_PATHS as $path) {
            $this->assertStringContainsString(
                '<loc>'.e(url($path)).'</loc>',
                $xml,
                "The static page [{$path}] is missing from the sitemap.",
            );
        }

        // The approved content.
        $this->assertStringContainsString(url('/areas/jakarta-selatan'), $xml, 'The approved area is missing.');
        $this->assertStringContainsString(url('/blog/panduan-memilih-tenda'), $xml, 'The approved article is missing.');

        // A draft is not published, and the booking page needs a session.
        $this->assertStringNotContainsString('/areas/halaman-draf', $xml, 'The sitemap lists a draft.');
        $this->assertStringNotContainsString('/booking', $xml, 'The sitemap lists the booking page.');
    }

    public function test_the_sitemap_escapes_a_slug_with_an_ampersand(): void
    {
        KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'a&b',
        ]);

        $xml = (string) $this->get('/sitemap.xml')->getContent();

        $this->assertStringContainsString('&', $xml, 'The ampersand was not escaped.');

        $parsed = simplexml_load_string($xml);

        $this->assertNotFalse($parsed, 'The sitemap is not well-formed XML.');
    }

    public function test_the_sitemap_carries_a_lastmod_from_the_update(): void
    {
        $konten = KontenSitus::factory()->create([
            'jenis' => KontenJenis::Area,
            'slug' => 'jakarta-selatan',
        ]);

        $konten->update(['judul' => 'Sewa Tenda Roder Jakarta Selatan']);

        $xml = (string) $this->get('/sitemap.xml')->getContent();

        $this->assertStringContainsString(
            $konten->fresh()->updated_at->toAtomString(),
            $xml,
            'The sitemap does not carry the last modification of the content.',
        );
    }

    public function test_robots_carries_the_stored_text_and_the_sitemap_line(): void
    {
        SiteSetting::put('seo.robots', "User-agent: *\nDisallow: /admin", SettingGroup::Seo);

        $response = $this->get('/robots.txt');

        $response->assertOk();

        $this->assertStringContainsString(
            'text/plain',
            (string) $response->headers->get('Content-Type'),
            'robots.txt is not served as plain text.',
        );

        $content = (string) $response->getContent();

        $this->assertStringContainsString('User-agent: *', $content, 'The stored text is missing.');
        $this->assertStringContainsString('Disallow: /admin', $content, 'The stored text is missing.');

        $this->assertStringContainsString(
            'Sitemap: '.url('/sitemap.xml'),
            $content,
            'The sitemap line is missing.',
        );

        $this->assertSame(
            1,
            substr_count($content, 'Sitemap:'),
            'The sitemap line appears more than once.',
        );
    }

    public function test_saving_robots_writes_one_ubah_row_and_refuses_an_invalid_line(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.seo.robots'), [
            'robots' => "User-agent: *\nDisallow: /admin\nDisallow: /owner",
        ]);

        $response->assertRedirect(route('admin.seo.index'));
        $response->assertSessionHas('web_manager_notice', 'robots_tersimpan');

        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('ubah', $log->action, 'The save was not audited as a change.');
        $this->assertSame('konfigurasi', $log->entity, 'The save was audited on the wrong entity.');

        $after = $log->after_value ?? [];

        $this->assertArrayHasKey('seo.robots', $after, 'The audit row does not carry the robots text.');
        $this->assertStringContainsString('Disallow: /owner', $after['seo.robots'], 'The audit row carries another text.');

        $this->assertSame(
            "User-agent: *\nDisallow: /admin\nDisallow: /owner",
            SiteSetting::get('seo.robots'),
            'The robots text was not stored.',
        );

        // A line that is not a directive is refused.
        $this->actingAs($webManager)->post(route('admin.seo.robots'), [
            'robots' => "User-agent: *\nBogus: x",
        ])->assertSessionHasErrors('robots');

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_the_seo_screens_are_closed_to_every_role_but_the_web_manager(): void
    {
        $screens = [
            'admin.seo.index',
            'admin.seo.redirects.index',
            'admin.seo.redirects.create',
        ];

        $roles = [
            Role::Owner,
            Role::Manager,
            Role::Staff,
            Role::Client,
        ];

        foreach ($roles as $role) {
            $account = User::factory()->create([
                'peran' => $role,
                'sub_kelas_staff' => $role === Role::Staff ? StaffSubclass::Marketing : null,
                // The Marketing Staff account holds the content module: the
                // platform boundary is the role, not the ability (ruling R23).
                'izin_modul' => $role === Role::Staff
                    ? ['content' => ['read' => true, 'write' => true]]
                    : null,
            ]);

            foreach ($screens as $screen) {
                $this->actingAs($account)->get(route($screen))->assertForbidden();
            }
        }

        $webManager = $this->webManager();

        foreach ($screens as $screen) {
            $this->actingAs($webManager)->get(route($screen))->assertOk();
        }
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
