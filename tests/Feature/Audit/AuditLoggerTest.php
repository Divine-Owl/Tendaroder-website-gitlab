<?php

namespace Tests\Feature\Audit;

use App\Audit\AuditLogBuilder;
use App\Audit\AuditLogger;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_an_action_writes_a_row_with_actor_action_and_entity(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $log = AuditLogger::record($manager, 'buat', 'akun', 42);

        $this->assertInstanceOf(AuditLog::class, $log);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'actor_id' => $manager->id,
            'actor_role' => 'manager',
            'action' => 'buat',
            'entity' => 'akun',
            'entity_id' => 42,
        ]);

        // The spec's column is `timestamp`; the table has no created_at/updated_at.
        $this->assertNotNull($log->timestamp);
        $this->assertInstanceOf(Carbon::class, $log->timestamp);
        $this->assertFalse($log->usesTimestamps());
    }

    public function test_actor_role_holds_the_actors_role_slug_for_every_role(): void
    {
        foreach (Role::cases() as $role) {
            $actor = User::factory()->create(['peran' => $role]);

            $log = AuditLogger::record($actor, 'masuk', 'akun', $actor->id);

            $this->assertSame($role->value, $log->fresh()->actor_role->value);
        }
    }

    public function test_audit_log_row_cannot_be_updated(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit_Log is append-only');

        $log->update(['action' => 'hapus']);
    }

    public function test_audit_log_row_cannot_be_saved_again_through_the_update_path(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $log->action = 'hapus';

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit_Log is append-only');

        // Eloquent's save() on an existing model issues the UPDATE itself,
        // without going through update().
        $log->save();
    }

    public function test_audit_log_row_cannot_be_deleted(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit_Log is append-only');

        $log->delete();
    }

    public function test_audit_log_row_cannot_be_force_deleted(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit_Log is append-only');

        $log->forceDelete();
    }

    public function test_audit_log_row_cannot_be_incremented(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audit_Log is append-only');

        $log->increment('entity_id');
    }

    public function test_a_builder_update_cannot_change_rows(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        try {
            AuditLog::query()->whereKey($log->id)->update(['action' => 'hapus']);

            $this->fail('A bulk builder update must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        try {
            AuditLog::query()->touch('timestamp');

            $this->fail('A builder touch must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        $this->assertSame('masuk', $log->fresh()->action);
    }

    public function test_a_builder_delete_cannot_remove_rows(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        try {
            AuditLog::query()->whereKey($log->id)->delete();

            $this->fail('A bulk builder delete must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        try {
            AuditLog::query()->whereKey($log->id)->forceDelete();

            $this->fail('A builder force delete must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertNotNull($log->fresh());
    }

    public function test_builder_increment_and_decrement_cannot_change_rows(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        $attempts = [
            fn () => AuditLog::query()->whereKey($log->id)->increment('entity_id'),
            fn () => AuditLog::query()->whereKey($log->id)->decrement('entity_id'),
            fn () => AuditLog::query()->whereKey($log->id)->incrementEach(['entity_id' => 1]),
            fn () => AuditLog::query()->whereKey($log->id)->decrementEach(['entity_id' => 1]),
        ];

        foreach ($attempts as $attempt) {
            try {
                $attempt();

                $this->fail('Builder increment and decrement must be rejected.');
            } catch (LogicException $exception) {
                $this->assertSame('Audit_Log is append-only', $exception->getMessage());
            }
        }

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'entity_id' => 1]);
    }

    public function test_a_builder_upsert_cannot_overwrite_rows(): void
    {
        $actor = User::factory()->create();
        $log = AuditLogger::record($actor, 'masuk', 'akun', 1);

        $row = [
            'id' => $log->id,
            'timestamp' => now(),
            'actor_id' => $actor->id,
            'actor_role' => 'manager',
            'action' => 'hapus',
            'entity' => 'akun',
        ];

        try {
            AuditLog::query()->upsert($row, 'id');

            $this->fail('A builder upsert must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        try {
            AuditLog::upsert($row, 'id');

            $this->fail('A model upsert must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        $this->assertSame('masuk', $log->fresh()->action);
    }

    public function test_a_builder_truncate_cannot_empty_the_table(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        try {
            AuditLog::query()->truncate();

            $this->fail('A builder truncate must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertNotNull($log->fresh());
    }

    public function test_builder_update_or_insert_cannot_overwrite_rows(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun', 1);

        try {
            AuditLog::query()->updateOrInsert(['id' => $log->id], ['action' => 'hapus']);

            $this->fail('A builder updateOrInsert must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit_Log is append-only', $exception->getMessage());
        }

        $this->assertSame('masuk', $log->fresh()->action);
    }

    public function test_builder_read_paths_still_work(): void
    {
        $actor = User::factory()->create();
        $log = AuditLogger::record($actor, 'masuk', 'akun', 1);

        $this->assertInstanceOf(AuditLogBuilder::class, AuditLog::query());

        $query = AuditLog::query()->where('action', 'masuk');

        $this->assertSame(1, $query->count());
        $this->assertCount(1, $query->get());
        $this->assertTrue($log->is(AuditLog::find($log->id)));
        $this->assertEquals($actor->id, AuditLog::query()->value('actor_id'));

        // The single write path still inserts through the custom builder.
        $second = AuditLogger::record($actor, 'keluar', 'akun', 1);

        $this->assertDatabaseCount('audit_logs', 2);
        $this->assertSame('keluar', $second->fresh()->action);
    }

    public function test_before_and_after_values_are_persisted_as_json(): void
    {
        $actor = User::factory()->create();

        $log = AuditLogger::record(
            $actor,
            'ubah',
            'budget',
            7,
            ['nilai' => 1000, 'status' => 'draft'],
            ['nilai' => 2500, 'status' => 'approved'],
        );

        $this->assertSame(
            ['nilai' => 1000, 'status' => 'draft'],
            $log->fresh()->before_value,
        );
        $this->assertSame(
            ['nilai' => 2500, 'status' => 'approved'],
            $log->fresh()->after_value,
        );

        $raw = DB::table('audit_logs')->where('id', $log->id)->first();

        $this->assertSame(['nilai' => 1000, 'status' => 'draft'], json_decode($raw->before_value, true));
        $this->assertSame(['nilai' => 2500, 'status' => 'approved'], json_decode($raw->after_value, true));
    }

    public function test_a_row_without_before_and_after_values_stores_nulls(): void
    {
        $log = AuditLogger::record(User::factory()->create(), 'masuk', 'akun');

        $this->assertNull($log->fresh()->before_value);
        $this->assertNull($log->fresh()->after_value);
        $this->assertNull($log->fresh()->entity_id);
    }

    public function test_an_unknown_action_is_rejected_without_writing_a_row(): void
    {
        $actor = User::factory()->create();

        try {
            AuditLogger::record($actor, 'tipu', 'akun');

            $this->fail('An unknown audit action must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('tipu', $exception->getMessage());
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_unknown_entity_is_rejected_without_writing_a_row(): void
    {
        $actor = User::factory()->create();

        try {
            AuditLogger::record($actor, 'buat', 'santai');

            $this->fail('An unknown audit entity must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('santai', $exception->getMessage());
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
