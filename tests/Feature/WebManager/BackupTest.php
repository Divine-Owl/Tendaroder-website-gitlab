<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Enums\SettingGroup;
use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BackupDumper;
use App\Support\WebManagerNotice;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

/**
 * The backup (concept/pages/web-manager.md:153-154).
 *
 * The dump is a plain-SQL file on the `local` disk: every base table, its
 * `CREATE TABLE` statement and its rows, escaped with PDO's own quoting. The
 * history is the `backup` audit rows — the file is written first and the row
 * second, so a failed dump leaves nothing behind.
 */
class BackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_backup_writes_the_dump_and_the_backup_row(): void
    {
        Storage::fake('local');

        // The clock is frozen, so the file's name is the name the test
        // asserts on.
        $this->travelTo(Carbon::parse('2026-10-28 09:30:00'));

        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.maintenance.backup'));

        $response->assertRedirect(route('admin.maintenance.index'));

        // The file is on the local disk, under its own minute.
        $this->assertTrue(
            Storage::disk('local')->exists('backups/2026-10-28-093000.sql'),
            'The backup file was not written.',
        );

        // One row, and it says the run succeeded.
        $this->assertDatabaseCount('audit_logs', 1);

        $row = AuditLog::first();
        $this->assertSame('backup', $row->action);
        $this->assertSame('konfigurasi', $row->entity);
        $this->assertNull($row->entity_id);
        $this->assertNull($row->before_value);
        $this->assertSame('berhasil', $row->after_value['status']);
        $this->assertSame('backups/2026-10-28-093000.sql', $row->after_value['berkas']);
        $this->assertGreaterThan(0, $row->after_value['ukuran']);

        // The size in the row is the size of the file on the disk.
        $this->assertSame(
            Storage::disk('local')->size('backups/2026-10-28-093000.sql'),
            $row->after_value['ukuran'],
        );

        // The history lists it.
        $history = $this->actingAs($webManager)->get(route('admin.maintenance.index'));
        $history->assertOk();
        $this->assertStringContainsString('backups/2026-10-28-093000.sql', $history->getContent());
    }

    public function test_the_backup_history_lists_the_runs_newest_first(): void
    {
        Storage::fake('local');

        $webManager = $this->webManager();

        // Twelve runs: the history shows ten of them, newest first.
        for ($index = 1; $index <= 12; $index++) {
            $this->travelTo(Carbon::parse('2026-10-28 09:00:00')->addMinutes($index));

            AuditLog::create([
                'timestamp' => now(),
                'actor_id' => $webManager->id,
                'actor_role' => 'web_manager',
                'action' => 'backup',
                'entity' => 'konfigurasi',
                'entity_id' => null,
                'before_value' => null,
                'after_value' => [
                    'berkas' => "backups/run-{$index}.sql",
                    'ukuran' => 100 * $index,
                    'tabel' => 5,
                    'status' => 'berhasil',
                ],
            ]);
        }

        $response = $this->actingAs($webManager)->get(route('admin.maintenance.index'));

        $response->assertOk();

        $html = $response->getContent();

        // The newest run is the twelfth, and it is on the screen.
        $this->assertStringContainsString('backups/run-12.sql', $html);

        // The oldest two are outside the ten the history shows.
        $this->assertStringNotContainsString('backups/run-2.sql', $html);
        $this->assertStringNotContainsString('backups/run-1.sql', $html);

        // The tenth run is the oldest one still on the screen.
        $this->assertStringContainsString('backups/run-3.sql', $html);

        // The newest is above the one before it: the order is the newest
        // first, never the other way round.
        $this->assertLessThan(
            strpos($html, 'backups/run-11.sql'),
            strpos($html, 'backups/run-12.sql'),
            'The backup history is not newest first.',
        );
    }

    public function test_a_failed_backup_writes_a_gagal_row_with_the_reason(): void
    {
        Storage::fake('local');

        // The dumper fails: the file is never written.
        $this->mock(BackupDumper::class, function (MockInterface $mock): void {
            $mock->shouldReceive('run')->once()->andThrow(new RuntimeException('Disk penuh.'));
        });

        $webManager = $this->webManager();

        $response = $this->actingAs($webManager)->post(route('admin.maintenance.backup'));

        $response->assertRedirect(route('admin.maintenance.index'));

        // One row, and it says the run failed.
        $this->assertDatabaseCount('audit_logs', 1);

        $row = AuditLog::first();
        $this->assertSame('backup', $row->action);
        $this->assertSame('gagal', $row->after_value['status']);
        $this->assertStringContainsString('RuntimeException', $row->after_value['alasan']);
        $this->assertStringContainsString('Disk penuh.', $row->after_value['alasan']);

        // No file was left behind.
        $this->assertSame([], Storage::disk('local')->files('backups'));

        // The notice names the failure.
        $response->assertSessionHas(WebManagerNotice::KEY, WebManagerNotice::BACKUP_GAGAL);
    }

    public function test_the_dump_contains_every_table_and_its_create_statement(): void
    {
        Storage::fake('local');

        $hasil = (new BackupDumper)->run();

        $isi = Storage::disk('local')->get($hasil['berkas']);

        // Every live base table of this database — the dump holds the whole
        // database, not the tables the screen cares about.
        $tables = DB::connection()->getPdo()->query(
            "SELECT TABLE_NAME
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->assertNotEmpty($tables, 'The database holds no base table at all.');

        foreach ($tables as $table) {
            $this->assertStringContainsString(
                "DROP TABLE IF EXISTS `{$table}`;",
                $isi,
                "The dump does not drop the table {$table} first.",
            );

            $this->assertMatchesRegularExpression(
                '/CREATE TABLE `'.preg_quote($table, '/').'`/i',
                $isi,
                "The dump does not carry the CREATE TABLE statement of {$table}.",
            );
        }

        // The header names the table count, and the footer restores the
        // foreign-key checks.
        $this->assertSame(count($tables), $hasil['tabel']);
        $this->assertStringContainsString('-- Tables: '.count($tables), $isi);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $isi);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=1;', $isi);

        // The dump never carries the connection: no DSN, no user and no
        // password. (The schema's own `password` column is part of the
        // database and belongs in a restorable dump; the *credential* does
        // not.)
        $this->assertStringNotContainsString('DB_PASSWORD', $isi);
        $this->assertStringNotContainsString('DB_USERNAME', $isi);
        $this->assertStringNotContainsString('mysql:host=', $isi);

        $credential = (string) config('database.connections.mysql.password');

        if ($credential !== '') {
            $this->assertStringNotContainsString($credential, $isi);
        }
    }

    public function test_the_dump_escapes_a_quote_and_a_newline_exactly_as_pdo_does(): void
    {
        Storage::fake('local');

        // A value with a quote and a newline in it.
        $raw = "nilai dengan 'kutip' dan\nbaris baru";

        SiteSetting::put('kontak.email', $raw, SettingGroup::Kontak);

        // The value as the database holds it: the JSON text of the column.
        $stored = DB::table('site_settings')->where('kunci', 'kontak.email')->value('nilai');

        $hasil = (new BackupDumper)->run();

        $isi = Storage::disk('local')->get($hasil['berkas']);

        // The dump carries PDO's own quoting of the value, verbatim: the
        // dumper never hand-rolls an escape.
        $quoted = DB::connection()->getPdo()->quote($stored);

        $this->assertStringContainsString(
            $quoted,
            $isi,
            'The dump does not carry the value exactly as PDO quotes it.',
        );

        // The quote inside the value is escaped, so the statement is still
        // one statement.
        $this->assertStringContainsString('\\\'', $isi, 'The dump did not escape the quote.');
    }

    /**
     * The Web Manager — the one role the platform screens belong to.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }
}
