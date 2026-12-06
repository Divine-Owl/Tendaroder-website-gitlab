<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\VisualTokens;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The site configuration (concept/pages/web-manager.md:131-149).
 *
 * The configuration is a set of key/value rows, written group by group and
 * audited as one change: a save that changes nothing writes no row at all,
 * because a log that fills with noise makes the Owner's filters useless.
 *
 * The appearance group is the exception: the visual tokens are the locked
 * direction's own values, displayed and never edited (ruling R16).
 */
class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_the_configuration_writes_one_ubah_on_konfigurasi(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'nama' => 'PT Tenda Roder Indonesia',
            'seo_judul' => 'Sewa Tenda Roder Indonesia',
        ]));

        $response->assertRedirect(route('admin.site'));
        $response->assertSessionHas('web_manager_notice', 'konfigurasi_tersimpan');

        // One change row, on the configuration, with no row of its own.
        $this->assertDatabaseCount('audit_logs', 1);

        $log = AuditLog::query()->firstOrFail();

        $this->assertSame('ubah', $log->action, 'The save was not audited as a change.');
        $this->assertSame('konfigurasi', $log->entity, 'The save was audited on the wrong entity.');
        $this->assertNull($log->entity_id, 'The configuration audit row points at a row of its own.');

        // Only the keys that changed are carried.
        $after = $log->after_value ?? [];

        $this->assertArrayHasKey('identitas.nama', $after, 'The changed name is missing from the audit row.');
        $this->assertArrayHasKey('seo.judul', $after, 'The changed SEO title is missing from the audit row.');
        $this->assertArrayNotHasKey(
            'bahasa.default',
            $after,
            'The audit row carries a key that did not change.',
        );
        $this->assertArrayNotHasKey(
            'kontak.whatsapp',
            $after,
            'The audit row carries a key that did not change.',
        );

        // The values are stored under their dotted names.
        $this->assertSame(
            'PT Tenda Roder Indonesia',
            SiteSetting::get('identitas.nama'),
            'The name was not stored.',
        );
        $this->assertSame(
            'Sewa Tenda Roder Indonesia',
            SiteSetting::get('seo.judul'),
            'The SEO title was not stored.',
        );
    }

    public function test_an_unchanged_configuration_writes_no_audit_row(): void
    {
        $webManager = $this->webManager();

        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'nama' => 'PT Tenda Roder Indonesia',
        ]));

        $this->assertDatabaseCount('audit_logs', 1);

        // The same save again: nothing changed, so nothing is written.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'nama' => 'PT Tenda Roder Indonesia',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_the_whatsapp_number_must_be_a_phone_number(): void
    {
        $webManager = $this->webManager();

        // A letter is not a phone number.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'whatsapp' => 'halo dunia',
        ]))->assertSessionHasErrors('whatsapp');

        $this->assertDatabaseCount('audit_logs', 0);

        // The specification's own number is accepted.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'whatsapp' => '0813-1473-1956',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            '0813-1473-1956',
            SiteSetting::get('kontak.whatsapp'),
            'The WhatsApp number was not stored.',
        );
    }

    public function test_a_menu_row_is_all_three_fields_or_none(): void
    {
        $webManager = $this->webManager();

        // A half-filled row is refused: a label without a path is a dead
        // link, and a path without a label is a nameless entry.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'menu_utama' => [
                ['label_id' => 'Beranda', 'label_en' => 'Home', 'path' => '/'],
                ['label_id' => 'Katalog', 'path' => '/catalogue'],
            ],
        ]))->assertSessionHasErrors('menu_utama');

        $this->assertDatabaseCount('audit_logs', 0);

        // A blank row is dropped, not refused: the form offers five rows
        // and only the filled ones are menu entries.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'menu_utama' => [
                ['label_id' => 'Beranda', 'label_en' => 'Home', 'path' => '/'],
                ['label_id' => '', 'label_en' => '', 'path' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $menu = SiteSetting::get('navigasi.utama');

        $this->assertIsArray($menu, 'The main menu was not stored.');
        $this->assertCount(1, $menu, 'The blank menu row was not dropped.');
        $this->assertSame('/', $menu[0]['path'], 'The stored menu row is the wrong one.');
    }

    public function test_a_menu_path_must_be_site_relative(): void
    {
        $webManager = $this->webManager();

        // An outside address is refused: the menu points at the site's own
        // pages.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'menu_utama' => [
                ['label_id' => 'Beranda', 'label_en' => 'Home', 'path' => 'https://contoh.co.id'],
            ],
        ]))->assertSessionHasErrors('menu_utama');

        $this->assertDatabaseCount('audit_logs', 0);

        // A site-relative path is accepted.
        $this->actingAs($webManager)->post(route('admin.site.update'), $this->payload([
            'menu_utama' => [
                ['label_id' => 'Katalog', 'label_en' => 'Catalogue', 'path' => '/catalogue'],
            ],
        ]))->assertSessionHasNoErrors();

        $menu = SiteSetting::get('navigasi.utama');

        $this->assertIsArray($menu, 'The main menu was not stored.');
        $this->assertSame('/catalogue', $menu[0]['path'], 'The menu path was not stored.');
    }

    public function test_the_visual_tokens_are_shown_and_cannot_be_posted(): void
    {
        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->get(route('admin.site'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The palette is displayed, token by token.
        foreach (VisualTokens::all() as $token => $value) {
            $this->assertStringContainsString($token, $html, 'The screen does not show the token.');
            $this->assertStringContainsString($value, $html, 'The screen does not show the value of the token.');
        }

        // The type roles are displayed too.
        foreach (VisualTokens::TYPE_ROLES as $role) {
            // The screen escapes what it shows, so the assertion reads the
            // escaped text: a role whose name carries an ampersand must not
            // be measured against the raw one.
            $this->assertStringContainsString(e($role['peran']), $html, 'The screen does not show the type role.');
            $this->assertStringContainsString(e($role['keluarga']), $html, 'The screen does not show the family of the role.');
        }

        // There is no input that could carry a token: the appearance group
        // is read-only text.
        $this->assertStringNotContainsString(
            'name="token"',
            $html,
            'The appearance group offers a token input.',
        );
        $this->assertStringNotContainsString(
            'name="css"',
            $html,
            'The appearance group offers a CSS input.',
        );

        // A crafted payload changes nothing and writes no row.
        $this->actingAs($webManager)->post(route('admin.site.update'), [
            'token' => '#000000',
            'css' => 'body { color: red; }',
        ]);

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_the_settings_defaults_are_rendered_when_nothing_is_stored(): void
    {
        $response = $this->actingAs($this->webManager())->get(route('admin.site'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The specification's own WhatsApp number, read from the model's
        // defaults.
        $this->assertStringContainsString(
            '0813-1473-1956',
            $html,
            'The default WhatsApp number is missing.',
        );

        // Indonesian is the primary language.
        $this->assertStringContainsString(
            'value="id"',
            $html,
            'The default language is missing.',
        );

        // Nothing is stored yet.
        $this->assertDatabaseCount('site_settings', 0);
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }

    /**
     * A complete configuration payload, with the given values on top of it.
     *
     * The payload carries every editable field, because a save writes every
     * submitted group: a test that leaves one out would measure a
     * half-written screen.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function payload(array $values = []): array
    {
        return array_merge([
            'nama' => 'PT Tenda Roder Indonesia',
            'tagline_id' => 'Tenda untuk setiap acara',
            'tagline_en' => 'A tent for every event',
            'logo_media_id' => null,
            'favicon_media_id' => null,
            'whatsapp' => '0813-1473-1956',
            'email' => 'halo@tendaroder.co.id',
            'alamat' => 'Jakarta, Indonesia',
            'sosial' => [
                'instagram' => 'https://instagram.com/tendaroder',
                'facebook' => '',
                'youtube' => '',
            ],
            'menu_utama' => [
                ['label_id' => 'Beranda', 'label_en' => 'Home', 'path' => '/'],
            ],
            'menu_footer' => [],
            'bahasa_default' => 'id',
            'toggle_en' => '1',
            'seo_judul' => 'Sewa Tenda Roder Indonesia',
            'seo_deskripsi' => 'Penyedia tenda roder untuk acara di Jabodetabek.',
            'seo_gambar_media_id' => null,
            'canonical_dasar' => 'https://tendaroder.co.id',
        ], $values);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }
}
