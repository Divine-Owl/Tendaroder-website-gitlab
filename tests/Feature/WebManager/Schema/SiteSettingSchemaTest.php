<?php

namespace Tests\Feature\WebManager\Schema;

use App\Enums\SettingGroup;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The key/value settings table and its helpers.
 *
 * Every default asserted here is one the specification writes down
 * (concept/pages/web-manager.md:130-149); an invented default would ship to
 * production, which is why the constant is tested rather than assumed.
 */
class SiteSettingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_settings_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('site_settings');
        sort($columns);

        $expected = ['id', 'kunci', 'kelompok', 'nilai', 'created_at', 'updated_at'];
        sort($expected);

        $this->assertSame($expected, $columns);
    }

    public function test_a_setting_key_is_unique(): void
    {
        SiteSetting::put('kontak.whatsapp', '0812-0000-0001', SettingGroup::Kontak);
        SiteSetting::put('kontak.whatsapp', '0812-0000-0002', SettingGroup::Kontak);

        $this->assertSame(1, SiteSetting::query()->where('kunci', 'kontak.whatsapp')->count());
        $this->assertSame('0812-0000-0002', SiteSetting::get('kontak.whatsapp'));
    }

    public function test_a_missing_setting_falls_back_to_the_default(): void
    {
        $this->assertSame(0, SiteSetting::query()->count());

        $this->assertSame('0813-1473-1956', SiteSetting::get('kontak.whatsapp'));

        // A key the constant does not know falls back to the caller's own
        // default, and to null when none is given.
        $this->assertSame('cadangan', SiteSetting::get('tidak.ada', 'cadangan'));
        $this->assertNull(SiteSetting::get('tidak.ada'));
    }

    public function test_a_default_that_is_null_wins_over_the_callers_fallback(): void
    {
        // The specification leaves the identity name unset, so the constant's
        // null is the answer — the caller's own fallback must not take its
        // place, or a screen would print a name nobody entered.
        $this->assertNull(SiteSetting::DEFAULTS['identitas.nama']);
        $this->assertNull(SiteSetting::get('identitas.nama', 'PT Tenda Roder Indonesia'));
    }

    public function test_a_stored_setting_wins_over_the_default(): void
    {
        SiteSetting::put('kontak.whatsapp', '0812-1111-2222', SettingGroup::Kontak);

        $this->assertSame('0812-1111-2222', SiteSetting::get('kontak.whatsapp'));
        $this->assertSame('0812-1111-2222', SiteSetting::query()->first()->nilai);
        $this->assertSame(SettingGroup::Kontak, SiteSetting::query()->first()->kelompok);
    }

    public function test_the_defaults_carry_the_specs_own_contact_number(): void
    {
        // concept/pages/web-manager.md:134 — the one number the spec states.
        $this->assertSame('0813-1473-1956', SiteSetting::DEFAULTS['kontak.whatsapp']);
        $this->assertSame('0813-1473-1956', SiteSetting::get('kontak.whatsapp'));

        // The language default and the maintenance flag the spec states.
        $this->assertSame('id', SiteSetting::DEFAULTS['bahasa.default']);
        $this->assertTrue(SiteSetting::DEFAULTS['bahasa.toggle_en']);
        $this->assertFalse(SiteSetting::DEFAULTS['situs.mode_pemeliharaan']);

        // The bilingual maintenance notice: one Indonesian line and its
        // English companion, the same pair shape the views use.
        $this->assertSame(['id', 'en'], array_keys(SiteSetting::DEFAULTS['situs.pesan_pemeliharaan']));
    }

    public function test_the_robots_default_disallows_every_private_area(): void
    {
        $robots = SiteSetting::get('seo.robots');

        $this->assertIsString($robots);

        foreach ([
            '/admin',
            '/owner',
            '/manager',
            '/dashboard',
            '/events',
            '/vendors',
            '/budgeting',
            '/reports',
            '/client',
        ] as $path) {
            $this->assertStringContainsString("Disallow: {$path}\n", $robots."\n");
        }

        // The Sitemap line is appended at render time (Task 40), never
        // stored, so the file can never name a stale host.
        $this->assertStringNotContainsString('Sitemap:', $robots);
    }
}
