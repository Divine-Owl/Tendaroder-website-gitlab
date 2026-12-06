<?php

namespace Tests\Feature\Owner;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Owner\WebManagerController;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class WebManagerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver, which never
        // writes the `sessions` table. The revocation test asserts on a real
        // session row, so it runs the driver `.env` uses as well. The
        // connection stays the default one, which already points at the test
        // database.
        config(['session.driver' => 'database']);
    }

    public function test_owner_creates_a_web_manager_account(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

        $response->assertRedirect(route('owner.web-manager.index'));

        $webManager = User::query()->where('email', 'budi@tendaroder.test')->sole();

        $this->assertSame(Role::WebManager, $webManager->role());
        $this->assertSame(AccountStatus::Aktif, $webManager->accountStatus());
        // A Web Manager carries no staff sub-class and no module toggles: the
        // role itself holds the read-only operational access.
        $this->assertNull($webManager->staffSubclass());
        $this->assertNull($webManager->izin_modul);
        // The typed password is hashed on its way into the database.
        $this->assertTrue(Hash::check('rahasia-panjang', $webManager->password));
        // The second factor is the Web Manager's own: the Owner creates the
        // account, but never sees or holds the secret.
        $this->assertNull($webManager->two_factor_secret);
        $this->assertNull($webManager->two_factor_confirmed_at);
    }

    public function test_creating_a_web_manager_revokes_the_previously_active_one(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

        $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload([
            'email' => 'citra@tendaroder.test',
            'telepon' => '0812-555-666',
        ]))->assertRedirect(route('owner.web-manager.index'));

        $first = User::query()->where('email', 'budi@tendaroder.test')->sole();
        $second = User::query()->where('email', 'citra@tendaroder.test')->sole();

        // The slot holds one account: the old one is revoked, never deleted.
        $this->assertSame(AccountStatus::Nonaktif, $first->accountStatus());
        $this->assertDatabaseHas('users', ['id' => $first->id, 'status' => 'nonaktif']);
        $this->assertSame(AccountStatus::Aktif, $second->accountStatus());

        // The revocation is audited, with the Owner as the actor.
        $revoke = AuditLog::query()->where('action', 'revoke')->sole();

        $this->assertSame($owner->id, $revoke->actor_id);
        $this->assertSame(Role::Owner, $revoke->actor_role);
        $this->assertSame('akun', $revoke->entity);
        $this->assertSame($first->id, $revoke->entity_id);
        $this->assertSame(['status' => 'aktif'], $revoke->before_value);
        $this->assertSame(['status' => 'nonaktif'], $revoke->after_value);
    }

    public function test_at_most_one_web_manager_is_active_after_concurrent_creations(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // Two creations, the second one arriving while the first slot is
        // still taken. One PHP process cannot interleave two HTTP requests,
        // so this test proves the invariant the mechanism has to hold — the
        // advisory lock and the row lock are exercised separately, in
        // `test_advisory_lock_is_held_while_the_web_manager_is_inserted`.
        $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

        $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload([
            'email' => 'citra@tendaroder.test',
            'telepon' => '0812-555-666',
        ]))->assertRedirect(route('owner.web-manager.index'));

        // Exactly one active Web Manager survives the second creation.
        $this->assertSame(1, User::query()
            ->where('peran', Role::WebManager)
            ->where('status', AccountStatus::Aktif->value)
            ->count());

        $this->assertSame(2, User::query()->where('peran', Role::WebManager)->count());
    }

    public function test_owner_revokes_the_web_manager_without_deleting_audit_entries(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // An audit row that already exists: revoking the account may not
        // touch the audit log.
        AuditLogger::record($webManager, 'masuk', 'akun', $webManager->id);

        // A live session of the account being revoked.
        DB::table('sessions')->insert([
            'id' => 'web-manager-session',
            'user_id' => $webManager->id,
            'payload' => 'web-manager-payload',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($owner)->post(route('owner.web-manager.revoke', $webManager));

        $response->assertRedirect(route('owner.web-manager.index'));

        $webManager->refresh();

        $this->assertSame(AccountStatus::Nonaktif, $webManager->accountStatus());
        // The row survives the revocation: the account is disabled, never
        // deleted, and it keeps its data.
        $this->assertDatabaseHas('users', ['id' => $webManager->id, 'status' => 'nonaktif']);

        // The audit log is append-only: the old row is still there and the
        // revocation added its own.
        $this->assertDatabaseHas('audit_logs', ['action' => 'masuk', 'entity_id' => $webManager->id]);
        $this->assertSame(2, AuditLog::query()->count());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $owner->id,
            'action' => 'revoke',
            'entity' => 'akun',
            'entity_id' => $webManager->id,
        ]);

        // The revoked account loses access immediately.
        $this->assertDatabaseMissing('sessions', ['user_id' => $webManager->id]);
    }

    public function test_manager_cannot_see_or_manage_the_web_manager_account(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The Manager does not see the Web Manager account at all.
        $this->actingAs($manager)->get(route('owner.web-manager.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('owner.web-manager.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('owner.web-manager.create'), $this->validWebManagerPayload())->assertForbidden();
        $this->actingAs($manager)->post(route('owner.web-manager.revoke', $webManager))->assertForbidden();

        // Nothing was created, revoked or audited by any of the refused
        // attempts.
        $this->assertSame(0, User::query()->where('email', 'budi@tendaroder.test')->count());
        $this->assertSame(AccountStatus::Aktif, $webManager->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_web_manager_account_creation_is_written_to_the_audit_log(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

        $webManager = User::query()->where('email', 'budi@tendaroder.test')->sole();
        $log = AuditLog::query()->where('action', 'buat')->sole();

        // The new Web Manager account is the actor of its own creation audit.
        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame(Role::WebManager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($webManager->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'nama' => 'Budi Santoso',
            'peran' => 'web_manager',
            'status' => 'aktif',
        ], $log->after_value);

        // The payload is stored verbatim, so no credential may reach it: not
        // the password, and not the two-factor secret.
        $this->assertArrayNotHasKey('password_awal', $log->after_value);
        $this->assertStringNotContainsString('rahasia-panjang', (string) json_encode($log->after_value));
        $this->assertStringNotContainsString('two_factor_secret', (string) json_encode($log->after_value));
    }

    public function test_web_manager_creation_rolls_back_when_the_audit_write_fails(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the account row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The account row and the audit row commit together or not at all: a
        // live account whose creation was never audited is exactly what the
        // audit log exists to prevent.
        $this->assertSame(0, User::query()->where('peran', Role::WebManager)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_failed_creation_leaves_the_previous_web_manager_active(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The account that is in the slot before the attempt.
        $previous = User::factory()->create(['peran' => Role::WebManager]);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails while the slot is being handed over.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The revocation of the account in the slot happens inside the same
        // transaction as the new account, so the failed audit write rolls
        // both back: the account in the slot is still active, and it is
        // still the only active Web Manager.
        $this->assertSame(AccountStatus::Aktif, $previous->refresh()->accountStatus());
        $this->assertSame(1, User::query()
            ->where('peran', Role::WebManager)
            ->where('status', AccountStatus::Aktif->value)
            ->count());

        // Nothing was created and nothing was audited.
        $this->assertSame(0, User::query()->where('email', 'budi@tendaroder.test')->count());
        $this->assertSame(1, User::query()->where('peran', Role::WebManager)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_owner_cannot_revoke_a_non_web_manager_account(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->actingAs($owner);

        // The policy refuses every target that is not the Web Manager
        // account, so the Owner's own account and a Manager account are out
        // of the Owner's reach.
        $this->assertFalse(Gate::allows('manage-web-manager', [$owner]));
        $this->assertFalse(Gate::allows('manage-web-manager', [$manager]));
        $this->assertTrue(Gate::allows('manage-web-manager', [$webManager]));

        // The route exists — the Web Manager account is revoked through it —
        // so the 403 below comes from the policy, not from a missing route.
        $this->post(route('owner.web-manager.revoke', $owner))->assertForbidden();
        $this->post(route('owner.web-manager.revoke', $manager))->assertForbidden();

        $this->assertSame(AccountStatus::Aktif, $owner->refresh()->accountStatus());
        $this->assertSame(AccountStatus::Aktif, $manager->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_owner_screen_shows_the_last_sign_in_from_the_audit_log(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager, 'nama' => 'Budi Web Manager']);
        $neverSignedIn = User::factory()->create(['peran' => Role::WebManager, 'nama' => 'Citra Web Manager']);

        // Two sign-ins for the same account: the newest one is the last
        // sign-in. The data model carries no last-login column, so the
        // screen derives it from the audit log.
        Carbon::setTestNow('2026-10-20 09:30:00');
        AuditLogger::record($webManager, 'masuk', 'akun', $webManager->id);

        Carbon::setTestNow('2026-10-25 14:05:00');
        AuditLogger::record($webManager, 'masuk', 'akun', $webManager->id);
        Carbon::setTestNow();

        $response = $this->actingAs($owner)->get(route('owner.web-manager.index'));

        $response->assertOk()
            ->assertSee('Budi Web Manager')
            ->assertSee('25/10/2026 14:05')
            // The older sign-in is not the last one.
            ->assertDontSee('20/10/2026 09:30');

        // The account that never signed in says so, in the active language.
        $response->assertSee('Citra Web Manager')
            ->assertSee('Belum pernah masuk');
    }

    public function test_advisory_lock_is_held_while_the_web_manager_is_inserted(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->configureSecondConnection();

        $holder = null;

        $event = 'eloquent.creating: '.User::class;

        // The model event fires inside the transaction that inserts the
        // account. Advisory locks are connection-scoped, so only a second
        // connection can see who holds the lock.
        User::creating(function () use (&$holder): void {
            $row = DB::connection('web_manager_probe')
                ->selectOne('SELECT IS_USED_LOCK(?) AS holder', [WebManagerController::LOCK_NAME]);

            $holder = $row->holder ?? null;
        });

        try {
            $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload())
                ->assertRedirect(route('owner.web-manager.index'));
        } finally {
            Event::forget($event);
            DB::purge('web_manager_probe');
        }

        // The critical section is guarded: the lock is held while the
        // account row is written.
        $this->assertNotNull($holder);
    }

    public function test_the_advisory_lock_failure_creates_nothing(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $active = User::factory()->create(['peran' => Role::WebManager]);

        $this->configureSecondConnection();

        $probe = DB::connection('web_manager_probe');

        // Another connection holds the slot lock: the creation must fail
        // cleanly instead of racing through it.
        $taken = $probe->selectOne('SELECT GET_LOCK(?, 1) AS acquired', [WebManagerController::LOCK_NAME]);

        $this->assertSame(1, (int) $taken->acquired);

        try {
            $response = $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload());
        } finally {
            $probe->selectOne('SELECT RELEASE_LOCK(?)', [WebManagerController::LOCK_NAME]);
            DB::purge('web_manager_probe');
        }

        // The request failed cleanly: no account was created, the account in
        // the slot was not revoked, and nothing was audited.
        $response->assertRedirect(route('owner.web-manager.index'));
        $this->assertSame(0, User::query()->where('email', 'budi@tendaroder.test')->count());
        $this->assertSame(AccountStatus::Aktif, $active->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);

        // The notice explains the failure, in the active language.
        $response->assertSessionHas('web_manager_notice');
        $this->withSessionCookie()->get(route('owner.web-manager.index'))
            ->assertOk()
            ->assertSee('Akun Web Manager sedang dibuat oleh permintaan lain');
    }

    public function test_an_over_long_value_is_rejected_inline(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The columns are `varchar(255)`: an over-length value is refused by
        // the form, with the bilingual copy, and never reaches the database
        // as a 500.
        $response = $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload([
            'nama' => str_repeat('B', 300),
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::WebManager)->count());

        $this->withSessionCookie()->get(route('owner.web-manager.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nama maksimal 255 karakter',
                'The name may be at most 255 characters',
            ]);

        $response = $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload([
            'email' => str_repeat('a', 250).'@tendaroder.test',
        ]));

        $response->assertSessionHasErrors(['email' => 'Email maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::WebManager)->count());

        $this->withSessionCookie()->get(route('owner.web-manager.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Email maksimal 255 karakter',
                'The email may be at most 255 characters',
            ]);

        $response = $this->actingAs($owner)->post(route('owner.web-manager.create'), $this->validWebManagerPayload([
            'telepon' => str_repeat('8', 300),
        ]));

        $response->assertSessionHasErrors(['telepon' => 'Nomor telepon maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::WebManager)->count());

        $this->withSessionCookie()->get(route('owner.web-manager.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nomor telepon maksimal 255 karakter',
                'The phone number may be at most 255 characters',
            ]);
    }

    public function test_revoking_an_already_revoked_web_manager_writes_no_audit_row(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create([
            'peran' => Role::WebManager,
            'status' => AccountStatus::Nonaktif,
        ]);

        // A live session of the account: a revocation that changes nothing
        // must not terminate it either.
        DB::table('sessions')->insert([
            'id' => 'revoked-web-manager-session',
            'user_id' => $webManager->id,
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($owner)->post(route('owner.web-manager.revoke', $webManager));

        // The guard redirects back silently: there is no change, so there is
        // nothing to audit and no session to terminate.
        $response->assertRedirect(route('owner.web-manager.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(AccountStatus::Nonaktif, $webManager->refresh()->accountStatus());
        $this->assertDatabaseHas('sessions', ['id' => 'revoked-web-manager-session', 'user_id' => $webManager->id]);
    }

    public function test_the_last_sign_in_reaches_the_view_as_a_date_instance(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        AuditLogger::record($webManager, 'masuk', 'akun', $webManager->id);

        $response = $this->actingAs($owner)->get(route('owner.web-manager.index'));

        // The screen formats the value with `format()`, so the aggregated
        // value has to reach the view as a date instance, exactly as the
        // row-by-row read did.
        $response->assertViewHas('lastSignIns', function ($lastSignIns) use ($webManager): bool {
            return $lastSignIns->get($webManager->id) instanceof CarbonInterface;
        });
    }

    public function test_the_last_sign_in_is_aggregated_in_sql(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        AuditLogger::record($webManager, 'masuk', 'akun', $webManager->id);

        $queries = [];

        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'audit_logs')) {
                $queries[] = $query->sql;
            }
        });

        $this->actingAs($owner)->get(route('owner.web-manager.index'))->assertOk();

        // The audit log grows forever, so the last sign-in is aggregated by
        // the database instead of being read row by row into PHP.
        $aggregated = false;

        foreach ($queries as $sql) {
            $sql = strtolower($sql);

            if (str_contains($sql, 'max(') && str_contains($sql, 'group by')) {
                $aggregated = true;
            }
        }

        $this->assertTrue($aggregated, 'the last sign-in is not aggregated in SQL');
    }

    /**
     * A web-manager-creation payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validWebManagerPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Budi Santoso',
            'email' => 'budi@tendaroder.test',
            'telepon' => '0812-333-444',
            'password_awal' => 'rahasia-panjang',
            'password_awal_confirmation' => 'rahasia-panjang',
        ], $overrides);
    }

    /**
     * Open a second connection to the same database.
     *
     * The advisory lock is connection-scoped: the test needs a session of
     * its own to see whether the lock is held.
     */
    private function configureSecondConnection(): void
    {
        config([
            'database.connections.web_manager_probe' => config('database.connections.mysql'),
        ]);
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's session back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
