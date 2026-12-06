<?php

namespace Tests\Feature\WebManager;

use App\Audit\AuditLogger;
use App\Dashboard\Metrics;
use App\Enums\AccountStatus;
use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The Web Manager's dashboard — "B1 · Ruang kendali"
 * (concept/pages/web-manager.md:67-77).
 *
 * The screen reads in four blocks: the health ledger (what the platform
 * holds), the backup band (the last run, its failures, the run strip), the
 * repair queue (the media a person has to act on) and the storage split per
 * folder. Every figure follows its own label, so no assertion here can be
 * satisfied by another block's number.
 *
 * It is the Web Manager's alone: a Manager and a Marketing Staff account hold
 * the Content module's write and still get 403.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_health_ledger_shows_the_media_counts_the_storage_size_and_the_pending_content(): void
    {
        Storage::fake('media');

        $webManager = $this->webManager();

        // The media rows name the Web Manager as their uploader, so the
        // accounts card counts the accounts this test creates and not the
        // media factory's own owners.
        $satu = Media::factory()->create(['ukuran' => 1024 * 1024, 'label_contoh' => true, 'diunggah_oleh' => $webManager->id]);
        $dua = Media::factory()->create(['ukuran' => 512 * 1024, 'label_contoh' => false, 'diunggah_oleh' => $webManager->id]);
        $tiga = Media::factory()->create(['ukuran' => 256 * 1024, 'label_contoh' => true, 'diunggah_oleh' => $webManager->id]);

        foreach ([$satu, $dua, $tiga] as $media) {
            Storage::disk('media')->put($media->path, 'isi berkas');
        }

        // One content proposal is waiting for the Owner's decision: the
        // ledger's fourth figure is the same aggregate the approval centre
        // reads.
        KontenSitus::factory()->create(['status' => KontenStatus::Menunggu, 'penulis_id' => $webManager->id]);

        // The accounts the card counts: one of each kind the Web Manager
        // administers, plus a revoked client the card must leave out.
        User::factory()->create(['peran' => Role::Client]);
        User::factory()->create(['peran' => Role::Staff, 'sub_kelas_staff' => StaffSubclass::AdminEvent]);
        User::factory()->create(['peran' => Role::Manager]);
        User::factory()->create(['peran' => Role::Client, 'status' => AccountStatus::Nonaktif]);

        Metrics::reset();

        $response = $this->actingAs($webManager)->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The ledger's four figures: three media rows (two still labelled
        // "contoh"), nothing broken, 1.8 MB stored, one content proposal
        // waiting.
        $mediaKpi = $this->kpi($html, 'Jumlah media');

        $this->assertMatchesRegularExpression('/>\s*3\s*<span/', $mediaKpi, 'The media count does not carry the real count.');
        $this->assertStringContainsString('2 berlabel contoh', $mediaKpi, 'The placeholder count is missing from the ledger.');

        $this->assertMatchesRegularExpression('/dash-kpi[^>]*>\s*0\s*<\/dd>/', $this->kpi($html, 'Perlu perbaikan'), 'The repair figure does not read zero.');
        $this->assertStringContainsString('1.8 MB', $this->kpi($html, 'Ukuran penyimpanan'), 'The storage figure does not carry the real size.');
        $this->assertMatchesRegularExpression('/>\s*1\s*<span/', $this->kpi($html, 'Konten menunggu persetujuan'), 'The pending-content figure is not the real count.');

        // The accounts card: the active accounts per role. A revoked account
        // is not counted — the card names the accounts that may work today.
        $this->assertStringContainsString('Akun aktif', $html, 'The accounts card is missing.');
        $this->assertMatchesRegularExpression('/Klien<\/dt>\s*<dd[^>]*>1<\/dd>/', $html, 'The accounts card does not count the active clients.');
        $this->assertMatchesRegularExpression('/Staff<\/dt>\s*<dd[^>]*>1<\/dd>/', $html, 'The accounts card does not count the active staff.');
        $this->assertMatchesRegularExpression('/Manager<\/dt>\s*<dd[^>]*>1<\/dd>/', $html, 'The accounts card does not count the active managers.');
    }

    public function test_every_platform_screen_is_reachable_from_the_two_row_navigation(): void
    {
        $response = $this->actingAs($this->webManager())->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The seven links, each on its own route, none of them lost.
        foreach ([
            'admin.media.index',
            'admin.content.index',
            'admin.users.index',
            'admin.site',
            'admin.seo.index',
            'admin.maintenance.index',
            'admin.audit.index',
        ] as $route) {
            $this->assertStringContainsString(
                'href="'.route($route).'"',
                $html,
                "The navigation offers no way to {$route}.",
            );
        }

        // The labels the page has always shown.
        foreach (['Media', 'Konten Situs', 'Pengguna', 'Konfigurasi', 'SEO & Migrasi', 'Pemeliharaan', 'Audit'] as $label) {
            $this->assertStringContainsString(e($label), $html, "The navigation does not name {$label}.");
        }

        // Two rows, two `nav` elements, two distinct accessible names — no
        // orphaned "Audit" on a line of its own.
        $this->assertStringContainsString('aria-label="Navigasi konten"', $html, 'The content row has no accessible name.');
        $this->assertStringContainsString('aria-label="Navigasi platform"', $html, 'The platform row has no accessible name.');

        $contentRow = $this->navRow($html, 'Navigasi konten');
        $platformRow = $this->navRow($html, 'Navigasi platform');

        foreach (['admin.media.index', 'admin.content.index', 'admin.users.index'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $contentRow, "The content row does not link {$route}.");
        }

        foreach (['admin.site', 'admin.seo.index', 'admin.maintenance.index', 'admin.audit.index'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $platformRow, "The platform row does not link {$route}.");
        }

        $this->assertStringNotContainsString('href="'.route('admin.audit.index').'"', $contentRow, 'Audit belongs to the platform row only.');
    }

    public function test_the_backup_band_shows_the_last_run_and_the_failure_count(): void
    {
        $webManager = $this->webManager();

        // The clock is frozen before the first request: the idle timeout
        // reads the last activity out of the session, and a clock that
        // jumps forward between two requests would end the session.
        $this->travelTo(Carbon::parse('2026-10-28 09:00:00'));

        // No backup yet: the band says so, in both languages.
        $kosong = $this->actingAs($webManager)->get(route('admin.dashboard'));

        $kosong->assertOk();

        $this->assertStringContainsString('Belum ada backup.', $this->html($kosong->getContent()), 'The backup band does not say that there is no backup.');

        // Two runs: one that failed and one that succeeded afterwards.
        AuditLogger::record($webManager, 'backup', 'konfigurasi', null, null, [
            'berkas' => 'backups/gagal.sql',
            'ukuran' => 0,
            'tabel' => 3,
            'status' => 'gagal',
            'alasan' => 'RuntimeException: Disk penuh.',
        ]);

        $this->travelTo(Carbon::parse('2026-10-28 09:10:00'));
        AuditLogger::record($webManager, 'backup', 'konfigurasi', null, null, [
            'berkas' => 'backups/berhasil.sql',
            'ukuran' => 2048,
            'tabel' => 3,
            'status' => 'berhasil',
        ]);

        $response = $this->actingAs($webManager)->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The band names the last run: its time, its size and its status.
        $this->assertMatchesRegularExpression(
            '/Waktu terakhir<\/dt>.*?<dd[^>]*>\s*28\/10\/2026 09:10\s*<\/dd>/s',
            $html,
            'The backup band does not carry the time of the last run.',
        );

        $this->assertMatchesRegularExpression(
            '/Ukuran<\/dt>.*?<dd[^>]*>\s*2\.0 KB\s*<\/dd>/s',
            $html,
            'The backup band does not carry the size of the last run.',
        );

        $this->assertStringContainsString('berhasil', $html, 'The backup band does not carry the status of the last run.');

        // And the number of runs that failed.
        $this->assertMatchesRegularExpression(
            '/Backup gagal<\/dt>.*?<dd[^>]*>\s*1\s*<\/dd>/s',
            $html,
            'The backup band does not count the failed runs.',
        );
    }

    public function test_the_backup_strip_draws_the_last_fourteen_runs_and_marks_a_failure_rust(): void
    {
        $webManager = $this->webManager();

        $this->travelTo(Carbon::parse('2026-10-01 09:00:00'));

        // Sixteen runs: the two oldest failed, the newest fourteen succeeded.
        // The strip keeps the last fourteen — it must not draw the two that
        // fell out of the window, and the all-time failure count still says 2.
        for ($i = 0; $i < 2; $i++) {
            AuditLogger::record($webManager, 'backup', 'konfigurasi', null, null, ['status' => 'gagal', 'alasan' => 'Disk penuh.']);
            $this->travelTo(now()->addMinutes(10));
        }

        for ($i = 0; $i < 14; $i++) {
            AuditLogger::record($webManager, 'backup', 'konfigurasi', null, null, ['status' => 'berhasil', 'ukuran' => 2048]);
            $this->travelTo(now()->addMinutes(10));
        }

        $response = $this->actingAs($webManager)->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());
        $strip = $this->strip($html);

        // The marks: fourteen of them, none of them rust — the failures are
        // older than the window.
        $this->assertSame(14, substr_count($strip, 'block h-6 w-full'), 'The strip does not draw exactly fourteen runs.');
        $this->assertSame(0, substr_count($strip, 'var(--color-rust)'), 'The strip marks a run that is not in the window as a failure.');

        // The strip's own sentence carries the same facts as text.
        $this->assertStringContainsString('14 Jalankan · 0 kegagalan', $html, 'The strip does not count its runs and failures in text.');

        // The all-time failure count is a different fact, and still 2.
        $this->assertMatchesRegularExpression(
            '/Backup gagal<\/dt>.*?<dd[^>]*>\s*2\s*<\/dd>/s',
            $html,
            'The backup band does not count every failed run.',
        );
    }

    public function test_a_failed_backup_is_named_in_the_backup_band(): void
    {
        $webManager = $this->webManager();

        // The latest run failed: the band names it, in rust, with a way to
        // the maintenance screen's history.
        $this->travelTo(Carbon::parse('2026-10-28 09:00:00'));
        AuditLogger::record($webManager, 'backup', 'konfigurasi', null, null, [
            'status' => 'gagal',
            'alasan' => 'RuntimeException: Disk penuh.',
        ]);

        $response = $this->actingAs($webManager)->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The band names the time, the reason and the way to the screen. The
        // `--rust` label carries its text; colour is never the only signal.
        $this->assertMatchesRegularExpression(
            '/<p[^>]*text-rust[^>]*>Backup gagal<\/p>/',
            $html,
            'The failed-backup row does not mark its label with the rust colour.',
        );

        $this->assertStringContainsString('28/10/2026 09:00', $html, 'The failed-backup row names no time.');
        $this->assertStringContainsString('RuntimeException: Disk penuh.', $html, 'The failed-backup row names no reason.');
        $this->assertStringContainsString(
            'href="'.route('admin.maintenance.index').'"',
            $html,
            'The failed-backup row offers no way to the maintenance screen.',
        );
    }

    public function test_the_repair_queue_lists_the_broken_rows_in_a_table(): void
    {
        Storage::fake('media');

        $tanpaAlt = Media::factory()->tanpaAlt()->create([
            'nama' => 'foto-tanpa-alt.jpg',
            'ukuran' => 204800,
            'folder' => MediaFolder::Galeri,
        ]);
        $rusak = Media::factory()->create(['nama' => 'foto-rusak.jpg']);
        $sehat = Media::factory()->create(['nama' => 'foto-sehat.jpg']);

        // Only the broken row's file is missing: the other two are on disk.
        Storage::disk('media')->put($tanpaAlt->path, 'isi berkas');
        Storage::disk('media')->put($sehat->path, 'isi berkas');

        $response = $this->actingAs($this->webManager())->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());
        $table = $this->repairTable($html);

        // The counts above the table match the rows behind them. The media
        // index has no query parameter for a broken file, so the counts are
        // plain numbers, not links.
        $this->assertMatchesRegularExpression('/Berkas hilang<\/dt>\s*<dd[^>]*>1<\/dd>/', $html, 'The repair queue does not count the missing files.');
        $this->assertMatchesRegularExpression('/Tanpa alt<\/dt>\s*<dd[^>]*>1<\/dd>/', $html, 'The repair queue does not count the rows without alt text.');

        // The table names the problem, the file, its folder, its size and the
        // day, and links to the row that needs the action.
        $this->assertStringContainsString('berkas hilang', $table, 'The broken row carries no problem chip.');
        $this->assertStringContainsString('alt kosong', $table, 'The row without alt text carries no problem chip.');
        $this->assertStringContainsString('foto-rusak.jpg', $table, 'The broken row is not named.');
        $this->assertStringContainsString('foto-tanpa-alt.jpg', $table, 'The row without alt text is not named.');
        $this->assertStringContainsString(tval(MediaFolder::Galeri->label()), $table, 'The row does not name its folder.');
        $this->assertStringContainsString('200.0 KB', $table, 'The row does not carry its size.');
        $this->assertStringContainsString($tanpaAlt->created_at->format('d/m/Y'), $table, 'The row does not carry its date.');
        $this->assertStringContainsString('href="'.route('admin.media.show', $rusak).'"', $table, 'The broken row offers no action.');
        $this->assertStringContainsString('href="'.route('admin.media.show', $tanpaAlt).'"', $table, 'The row without alt text offers no action.');

        // The healthy row belongs to neither queue.
        $this->assertStringNotContainsString('foto-sehat.jpg', $table, 'A healthy row is listed in the repair queue.');
    }

    public function test_the_storage_block_splits_the_same_rows_by_folder(): void
    {
        Storage::fake('media');

        $hero = Media::factory()->create(['ukuran' => 1024 * 1024, 'folder' => MediaFolder::Hero]);
        $katalog = Media::factory()->create(['ukuran' => 512 * 1024, 'folder' => MediaFolder::Katalog]);
        $rusak = Media::factory()->create(['ukuran' => 0, 'folder' => MediaFolder::Promo]);

        foreach ([$hero, $katalog] as $media) {
            Storage::disk('media')->put($media->path, 'isi berkas');
        }

        $response = $this->actingAs($this->webManager())->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The chart is labelled, its unit stated, and the exact total printed
        // beside it — the same total the health ledger carries.
        $this->assertStringContainsString('aria-label="Penyimpanan per folder (MB)"', $html, 'The storage chart has no accessible name.');
        $this->assertStringContainsString('Nilai dalam MB', $html, 'The storage chart does not state its unit.');
        $this->assertStringContainsString('1.5 MB', $html, 'The storage block does not carry the exact total.');
        $this->assertMatchesRegularExpression('/Ukuran penyimpanan<\/dt>.*?1\.5 MB/s', $html, 'The ledger and the folder split disagree about the total.');

        // The folders with bytes get their bar; the empty ones still carry a
        // row of zero, so no folder silently disappears from the register.
        $this->assertStringContainsString('Hero', $html);
        $this->assertStringContainsString('Katalog', $html);
        $this->assertStringContainsString('Galeri', $html);
    }

    public function test_the_dashboard_is_closed_to_every_role_but_the_web_manager(): void
    {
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

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();

        $this->actingAs($this->webManager())->get(route('admin.dashboard'))->assertOk();
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }

    /**
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
    }

    /**
     * One figure of the health ledger, from its label to the end of its block.
     *
     * The ledger is isolated because the page carries figures in four blocks:
     * a presence assertion on the whole page could be satisfied by another
     * block's number.
     */
    private function kpi(string $html, string $label): string
    {
        preg_match('/'.preg_quote($label, '/').'<\/dt>(.*?)<\/div>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    /**
     * One row of the two-row navigation, from its own accessible name to the
     * end of the `nav` element.
     */
    private function navRow(string $html, string $ariaLabel): string
    {
        preg_match('/aria-label="'.preg_quote($ariaLabel, '/').'".*?<\/nav>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    /**
     * The backup strip's plot, from its `role="img"` to the end of its box.
     */
    private function strip(string $html): string
    {
        preg_match('/role="img"[^>]*aria-label="Empat belas backup terakhir[^"]*".*?<\/div>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    /**
     * The repair table, isolated from the rest of the page: the counts above
     * it carry numbers of their own.
     */
    private function repairTable(string $html): string
    {
        preg_match('/<table[^>]*aria-label="Antrean perbaikan".*?<\/table>/s', $html, $matches);

        return $matches[0] ?? '';
    }
}
