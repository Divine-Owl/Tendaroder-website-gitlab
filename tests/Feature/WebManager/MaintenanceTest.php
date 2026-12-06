<?php

namespace Tests\Feature\WebManager;

use App\Enums\Module;
use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The maintenance screen (concept/pages/web-manager.md:151-166).
 *
 * The screen holds five actions — clear the cache, run a backup, export the
 * data, toggle maintenance mode — and three integrity checks. It is the Web
 * Manager's alone: a Manager and a Marketing Staff account hold the Content
 * module's write and still get 403.
 */
class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_maintenance_screen_is_the_web_managers_alone(): void
    {
        // A guest is sent to sign-in: the `auth` middleware answers before
        // the gate does. The check comes first, because `actingAs()` leaves
        // the account on the guard for the rest of the test.
        $this->get(route('admin.maintenance.index'))->assertRedirect(route('login'));

        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The Marketing Staff account whose Manager switched the Content
        // module's write on: it holds the ability the screens ask for and is
        // still not the platform role.
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Content->value => ['read' => true, 'write' => true],
            ],
        ]);

        $client = User::factory()->create(['peran' => Role::Client]);

        // All four are refused.
        $this->actingAs($owner)->get(route('admin.maintenance.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.maintenance.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.maintenance.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.maintenance.index'))->assertForbidden();

        // Only the Web Manager is admitted.
        $this->actingAs($this->webManager())->get(route('admin.maintenance.index'))->assertOk();
    }

    public function test_clearing_the_cache_empties_it_and_is_audited(): void
    {
        $webManager = $this->webManager();

        // Put something in the cache.
        cache()->put('test_key', 'test_value', 3600);
        $this->assertSame('test_value', cache()->get('test_key'));

        $response = $this->actingAs($webManager)->post(route('admin.maintenance.cache'));

        $response->assertRedirect();
        $this->assertNull(cache()->get('test_key'), 'The cache was not cleared.');

        // One audit row was written.
        $this->assertDatabaseCount('audit_logs', 1);

        $row = AuditLog::first();
        $this->assertSame('ubah', $row->action);
        $this->assertSame('konfigurasi', $row->entity);
        $this->assertSame($webManager->id, $row->actor_id);
        $this->assertNull($row->before_value);
        $this->assertSame([
            'cache_publik' => 'dibersihkan',
            'tampilan_terkompilasi' => 'dibersihkan',
        ], $row->after_value);
    }

    public function test_the_maintenance_mode_is_a_setting_and_is_audited(): void
    {
        $webManager = $this->webManager();

        // The mode starts off.
        $this->assertFalse(SiteSetting::get('situs.mode_pemeliharaan', false));

        // Toggle it on.
        $on = $this->actingAs($webManager)->post(route('admin.maintenance.mode'), [
            'aktif' => '1',
        ]);

        $on->assertRedirect();
        $this->assertTrue(SiteSetting::get('situs.mode_pemeliharaan', false));

        // One audit row was written.
        $this->assertDatabaseCount('audit_logs', 1);

        $row = AuditLog::first();
        $this->assertSame('ubah', $row->action);
        $this->assertSame('konfigurasi', $row->entity);
        $this->assertSame(['situs.mode_pemeliharaan' => false], $row->before_value);
        $this->assertSame(['situs.mode_pemeliharaan' => true], $row->after_value);

        // Toggle it off again.
        $off = $this->actingAs($webManager)->post(route('admin.maintenance.mode'), [
            'aktif' => '0',
        ]);

        $off->assertRedirect();
        $this->assertFalse(SiteSetting::get('situs.mode_pemeliharaan', false));

        // Two rows now.
        $this->assertDatabaseCount('audit_logs', 2);

        // A second identical POST writes no row.
        $again = $this->actingAs($webManager)->post(route('admin.maintenance.mode'), [
            'aktif' => '0',
        ]);

        $again->assertRedirect();
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_a_guest_gets_503_while_the_mode_is_on(): void
    {
        // Turn the mode on.
        SiteSetting::put('situs.mode_pemeliharaan', true, SettingGroup::Pemeliharaan);

        // A guest hitting the home page gets 503.
        $response = $this->get('/');

        $response->assertStatus(503);
        $this->assertStringContainsString('Situs sedang dalam pemeliharaan.', $response->getContent());
        $this->assertStringContainsString('The site is under maintenance.', $response->getContent());
    }

    public function test_the_sign_in_page_and_the_health_check_stay_reachable(): void
    {
        SiteSetting::put('situs.mode_pemeliharaan', true, SettingGroup::Pemeliharaan);

        $this->get('/signin')->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_a_signed_in_account_passes_the_maintenance_page(): void
    {
        SiteSetting::put('situs.mode_pemeliharaan', true, SettingGroup::Pemeliharaan);

        $client = User::factory()->create(['peran' => Role::Client]);

        $this->actingAs($client)->get('/client')->assertOk();
    }

    public function test_an_export_writes_the_file_and_the_ekspor_row(): void
    {
        Storage::fake('local');

        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.maintenance.export'));

        $response->assertOk();
        $response->assertDownload();

        // One audit row was written.
        $this->assertDatabaseCount('audit_logs', 1);

        $row = AuditLog::first();
        $this->assertSame('ekspor', $row->action);
        $this->assertSame('konfigurasi', $row->entity);
        $this->assertNull($row->before_value);
        $this->assertArrayHasKey('berkas', $row->after_value);
        $this->assertArrayHasKey('ukuran', $row->after_value);
        $this->assertSame(['pengaturan', 'konten', 'media', 'pengalihan'], $row->after_value['bagian']);
    }

    public function test_the_export_carries_no_account_rows_or_secrets(): void
    {
        Storage::fake('local');

        $this->actingAs($this->webManager())->post(route('admin.maintenance.export'));

        // Read the downloaded file from the fake disk.
        $files = Storage::disk('local')->files('exports');
        $this->assertNotEmpty($files, 'No export file was created.');

        $content = Storage::disk('local')->get($files[0]);
        $data = json_decode($content, true);

        // Only the four sections the spec names are present.
        $this->assertArrayHasKey('pengaturan', $data);
        $this->assertArrayHasKey('konten', $data);
        $this->assertArrayHasKey('media', $data);
        $this->assertArrayHasKey('pengalihan', $data);

        // No user rows, no passwords, no TOTP secrets.
        $this->assertArrayNotHasKey('users', $data);
        $json = json_encode($data);
        $this->assertStringNotContainsString('password', $json);
        $this->assertStringNotContainsString('two_factor_secret', $json);
    }

    public function test_a_get_never_mutates(): void
    {
        $webManager = $this->webManager();

        $this->actingAs($webManager)->get(route('admin.maintenance.index'))->assertOk();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_web_manager_reads_events_but_cannot_write_them(): void
    {
        $webManager = $this->webManager();

        // The event the Web Manager may read but never write.
        $event = Event::factory()->create();

        // The web manager can read events (module capability includes read for all modules).
        $this->actingAs($webManager)->get(route('events.index'))->assertOk();
        $this->actingAs($webManager)->get(route('events.show', $event))->assertOk();

        // But cannot write: neither the form nor the submit.
        $this->actingAs($webManager)->post(route('events.create'), [])->assertForbidden();
        $this->actingAs($webManager)->post(route('events.store'), [])->assertForbidden();
        $this->actingAs($webManager)->post(route('events.update', $event), [])->assertForbidden();
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
