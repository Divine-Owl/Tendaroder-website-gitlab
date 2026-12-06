<?php

namespace Tests\Feature\WebManager;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use PDOException;
use Tests\TestCase;

/**
 * The database half of the audit log's immutability.
 *
 * The application layer refuses to update or delete a row
 * (`tests/Feature/Audit/AuditLoggerTest.php`); this test proves the
 * **database** half: the application's own runtime account holds `SELECT`
 * and `INSERT` on `audit_logs` and nothing else, so a raw statement through
 * the base query builder is refused by the server with error 1142.
 *
 * The proof connects as the **restricted** account through a second PDO. It
 * therefore uses `DatabaseTruncation` and not `RefreshDatabase`: a second
 * connection cannot see a row written inside the suite's uncommitted
 * transaction.
 *
 * Without the guard credentials the test skips itself. With
 * `AUDIT_GUARD_REQUIRED=1` it fails instead, naming the runbook — the
 * pre-merge check sets it, so the proof cannot be skipped where it matters.
 */
class AuditImmutabilityTest extends TestCase
{
    use DatabaseTruncation;

    public function test_the_runtime_account_can_select_and_insert_the_audit_log(): void
    {
        $pdo = $this->guardPdo();

        $before = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

        // The account may append: the log is written by the application on
        // every action.
        $id = $this->insertAuditRow($pdo);

        $this->assertGreaterThan(0, $id, 'The restricted account could not append to the audit log.');

        $after = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

        $this->assertSame($before + 1, $after, 'The appended row did not reach the table.');

        // And it may read: the audit screen is built out of these rows.
        $read = $pdo->query("SELECT action FROM audit_logs WHERE id = {$id}")->fetchColumn();

        $this->assertSame('ubah', $read);
    }

    public function test_the_runtime_account_cannot_update_the_audit_log(): void
    {
        $pdo = $this->guardPdo();

        $id = $this->insertAuditRow($pdo);

        $before = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        $action = $pdo->query("SELECT action FROM audit_logs WHERE id = {$id}")->fetchColumn();

        try {
            $pdo->exec("UPDATE audit_logs SET action = 'hapus' WHERE id = {$id}");

            $this->fail('The restricted account was allowed to update the audit log.');
        } catch (PDOException $e) {
            $this->assertSame(1142, $e->errorInfo[1] ?? null, 'The refusal was not a privilege error.');
        }

        $after = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

        $this->assertSame($before, $after, 'The refused update changed the row count.');

        $still = $pdo->query("SELECT action FROM audit_logs WHERE id = {$id}")->fetchColumn();

        $this->assertSame($action, $still, 'The refused update changed the row.');
    }

    public function test_the_runtime_account_cannot_delete_the_audit_log(): void
    {
        $pdo = $this->guardPdo();

        $id = $this->insertAuditRow($pdo);

        $before = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

        try {
            $pdo->exec("DELETE FROM audit_logs WHERE id = {$id}");

            $this->fail('The restricted account was allowed to delete from the audit log.');
        } catch (PDOException $e) {
            $this->assertSame(1142, $e->errorInfo[1] ?? null, 'The refusal was not a privilege error.');
        }

        $after = (int) $pdo->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();

        $this->assertSame($before, $after, 'The refused delete changed the row count.');
    }

    public function test_the_runtime_account_cannot_update_or_delete_an_approval_snapshot(): void
    {
        $pdo = $this->guardPdo();

        // The table belongs to Phase 3. On a database that does not have it
        // yet, this half of the proof is skipped rather than faked.
        if (! Schema::hasTable('approval_snapshots')) {
            $this->markTestSkipped('The approval_snapshots table does not exist in this database yet.');
        }

        // The account may read the table.
        $pdo->query('SELECT COUNT(*) FROM approval_snapshots')->fetchColumn();

        $before = (int) $pdo->query('SELECT COUNT(*) FROM approval_snapshots')->fetchColumn();

        try {
            $pdo->exec('UPDATE approval_snapshots SET entity_type = entity_type');

            $this->fail('The restricted account was allowed to update an approval snapshot.');
        } catch (PDOException $e) {
            $this->assertSame(1142, $e->errorInfo[1] ?? null, 'The refusal was not a privilege error.');
        }

        try {
            $pdo->exec('DELETE FROM approval_snapshots');

            $this->fail('The restricted account was allowed to delete an approval snapshot.');
        } catch (PDOException $e) {
            $this->assertSame(1142, $e->errorInfo[1] ?? null, 'The refusal was not a privilege error.');
        }

        $after = (int) $pdo->query('SELECT COUNT(*) FROM approval_snapshots')->fetchColumn();

        $this->assertSame($before, $after, 'A refused change altered the snapshot rows.');
    }

    /**
     * The restricted account's own connection.
     *
     * The credentials live in the environment and never in the repository:
     * `AUDIT_GUARD_USERNAME` and `AUDIT_GUARD_PASSWORD`, with
     * `AUDIT_GUARD_HOST` (default `127.0.0.1`) and `AUDIT_GUARD_PORT`
     * (default `3306`).
     */
    private function guardPdo(): PDO
    {
        $username = env('AUDIT_GUARD_USERNAME');
        $password = env('AUDIT_GUARD_PASSWORD');

        if (! is_string($username) || $username === '' || ! is_string($password) || $password === '') {
            if ((string) env('AUDIT_GUARD_REQUIRED') === '1') {
                $this->fail(
                    'The audit guard credentials are required. Run database/grants/audit-immutability.sql as root, '
                    .'then set AUDIT_GUARD_USERNAME and AUDIT_GUARD_PASSWORD.',
                );
            }

            $this->markTestSkipped(
                'Run database/grants/audit-immutability.sql as root, then set AUDIT_GUARD_USERNAME and AUDIT_GUARD_PASSWORD.',
            );
        }

        $host = (string) (env('AUDIT_GUARD_HOST') ?: '127.0.0.1');
        $port = (string) (env('AUDIT_GUARD_PORT') ?: '3306');

        return new PDO(
            "mysql:host={$host};port={$port};dbname=".DB::getDatabaseName().';charset=utf8mb4',
            $username,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }

    /**
     * Append one row to the audit log, through the restricted account.
     */
    private function insertAuditRow(PDO $pdo): int
    {
        $actor = User::factory()->create(['peran' => Role::WebManager]);

        $statement = $pdo->prepare(
            'INSERT INTO audit_logs
                (timestamp, actor_id, actor_role, action, entity, entity_id, before_value, after_value)
             VALUES (NOW(), ?, ?, ?, ?, NULL, NULL, ?)'
        );

        $statement->execute([
            $actor->id,
            'web_manager',
            'ubah',
            'konfigurasi',
            json_encode(['status' => 'berhasil'], JSON_UNESCAPED_UNICODE),
        ]);

        return (int) $pdo->lastInsertId();
    }
}
