<?php

namespace Tests\Feature\Owner;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class ManagerManagementTest extends TestCase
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

    public function test_owner_creates_a_manager_account(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());

        $response->assertRedirect(route('owner.managers.index'));

        $manager = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame(Role::Manager, $manager->role());
        $this->assertSame(AccountStatus::Aktif, $manager->accountStatus());
        // A Manager carries no staff sub-class and no module toggles: the
        // role itself holds every operational module.
        $this->assertNull($manager->staffSubclass());
        $this->assertNull($manager->izin_modul);
        // The typed password is hashed on its way into the database.
        $this->assertTrue(Hash::check('rahasia-panjang', $manager->password));
    }

    public function test_new_manager_account_is_written_to_the_audit_log_with_action_buat(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());

        $manager = User::query()->where('email', 'sari@tendaroder.test')->sole();
        $log = AuditLog::query()->where('action', 'buat')->sole();

        // The new Manager account is the actor of its own creation audit.
        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($manager->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'nama' => 'Sari Wijaya',
            'peran' => 'manager',
            'status' => 'aktif',
        ], $log->after_value);

        // The payload is stored verbatim, so no credential may reach it.
        $this->assertArrayNotHasKey('password_awal', $log->after_value);
        $this->assertStringNotContainsString('rahasia-panjang', (string) json_encode($log->after_value));
    }

    public function test_owner_revokes_and_reactivates_a_manager(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($owner)->post(route('owner.managers.revoke', $manager));

        $response->assertRedirect(route('owner.managers.index'));

        $manager->refresh();

        $this->assertSame(AccountStatus::Nonaktif, $manager->accountStatus());
        // The row survives the revocation: the account is disabled, never
        // deleted, and it keeps its data.
        $this->assertDatabaseHas('users', ['id' => $manager->id, 'status' => 'nonaktif']);

        $revoke = AuditLog::query()->where('action', 'revoke')->sole();

        $this->assertSame($owner->id, $revoke->actor_id);
        $this->assertSame(Role::Owner, $revoke->actor_role);
        $this->assertSame('revoke', $revoke->action);
        $this->assertSame('akun', $revoke->entity);
        $this->assertSame($manager->id, $revoke->entity_id);
        $this->assertSame(['status' => 'aktif'], $revoke->before_value);
        $this->assertSame(['status' => 'nonaktif'], $revoke->after_value);

        // The reactivation restores the account. The audit vocabulary has no
        // separate "reactivate" action: `ubah` is the correct mapping.
        $this->actingAs($owner)->post(route('owner.managers.reactivate', $manager))
            ->assertRedirect(route('owner.managers.index'));

        $manager->refresh();

        $this->assertSame(AccountStatus::Aktif, $manager->accountStatus());
        $this->assertDatabaseHas('users', ['id' => $manager->id, 'status' => 'aktif']);

        $change = AuditLog::query()->where('action', 'ubah')->sole();

        $this->assertSame($owner->id, $change->actor_id);
        $this->assertSame(Role::Owner, $change->actor_role);
        $this->assertSame('akun', $change->entity);
        $this->assertSame($manager->id, $change->entity_id);
        $this->assertSame(['status' => 'nonaktif'], $change->before_value);
        $this->assertSame(['status' => 'aktif'], $change->after_value);
    }

    public function test_revoked_manager_cannot_sign_in(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($owner)->post(route('owner.managers.revoke', $manager));

        // The sign-in attempt below must run as a guest: the guard still
        // holds the Owner the revocation was posted with.
        $this->app['auth']->forgetGuards();

        // A revoked account may not sign in.
        $response = $this->post('/signin', [
            'email' => $manager->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan']);
        $this->assertGuest();

        // Once the Owner reactivates it, the account signs in again.
        $this->actingAs($owner)->post(route('owner.managers.reactivate', $manager));

        $this->app['auth']->forgetGuards();

        $this->post('/signin', [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($manager);
    }

    public function test_manager_and_client_cannot_open_the_owner_managers_screen(): void
    {
        // A guest is sent to the sign-in page.
        $this->get(route('owner.managers.index'))->assertRedirect(route('login'));
        $this->get(route('owner.managers.create'))->assertRedirect(route('login'));

        // Every authenticated account outside the Owner role gets a 403.
        foreach ([Role::Manager, Role::Client, Role::Staff, Role::WebManager] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->actingAs($user)->get(route('owner.managers.index'))->assertForbidden();
            $this->actingAs($user)->get(route('owner.managers.create'))->assertForbidden();
            $this->actingAs($user)->post(route('owner.managers.create'), $this->validManagerPayload())->assertForbidden();
        }

        // No account was created by any of the refused attempts.
        $this->assertSame(0, User::query()->where('email', 'sari@tendaroder.test')->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_owner_screen_does_not_list_staff_or_web_manager_accounts(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner, 'nama' => 'Owning Dipersma']);
        $manager = User::factory()->create([
            'peran' => Role::Manager,
            'nama' => 'Rina Manager',
            'email' => 'rina@tendaroder.test',
        ]);
        $staff = User::factory()->create(['peran' => Role::Staff, 'nama' => 'Sari Staff']);
        $webManager = User::factory()->create(['peran' => Role::WebManager, 'nama' => 'Budi Web Manager']);
        $client = User::factory()->create(['peran' => Role::Client, 'nama' => 'Citra Client']);

        $response = $this->actingAs($owner)->get(route('owner.managers.index'));

        $response->assertOk()
            ->assertSee('Rina Manager')
            ->assertSee('rina@tendaroder.test')
            // The screen administers Manager accounts only: every other
            // account stays out of it.
            ->assertDontSee('Sari Staff')
            ->assertDontSee('Budi Web Manager')
            ->assertDontSee('Citra Client')
            ->assertDontSee('Owning Dipersma');
    }

    public function test_manager_creation_rolls_back_when_the_audit_write_fails(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the account row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The account row and the audit row commit together or not at all: a
        // live account whose creation was never audited is exactly what the
        // audit log exists to prevent.
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_manager_creation_requires_a_phone_number(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $payload = $this->validManagerPayload();

        unset($payload['telepon']);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $payload);

        $response->assertSessionHasErrors('telepon');
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());
    }

    public function test_manager_creation_rejects_a_mismatched_password_confirmation(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'password_awal_confirmation' => 'rahasia-panjang-lain',
        ]));

        $response->assertSessionHasErrors('password_awal_confirmation');
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());

        // The old input is flashed back to the form, but the initial
        // password never is.
        $this->assertSame('sari@tendaroder.test', session()->getOldInput('email'));
        $this->assertNull(session()->getOldInput('password_awal'));
        $this->assertNull(session()->getOldInput('password_awal_confirmation'));
    }

    public function test_manager_creation_rejects_a_duplicate_email_inline(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        User::factory()->create(['email' => 'sari@tendaroder.test']);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());

        // The failed attempt lands on the form, wherever it was posted from.
        $response->assertRedirect(route('owner.managers.create'));
        $response->assertSessionHasErrors(['email' => 'Email sudah terdaftar']);
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());

        // The error is shown on the form, in both languages.
        $this->withSessionCookie()->get(route('owner.managers.create'))
            ->assertOk()
            ->assertSeeInOrder(['Email sudah terdaftar', 'This email is already registered']);
    }

    public function test_manager_creation_ignores_a_crafted_role_in_the_payload(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            // A crafted payload may not lift the account above Manager: the
            // request never accepts `peran` at all, so the field is ignored.
            'peran' => Role::Owner->value,
        ]));

        $response->assertRedirect(route('owner.managers.index'));

        $manager = User::query()->where('email', 'sari@tendaroder.test')->sole();

        // The account is a Manager, not the Owner the payload asked for.
        $this->assertSame(Role::Manager, $manager->role());
        // Only the Owner that made the request exists: the payload minted no
        // second Owner account.
        $this->assertSame(1, User::query()->where('peran', Role::Owner)->count());
        $this->assertSame($owner->id, User::query()->where('peran', Role::Owner)->sole()->id);

        // The audit row records the role the account really carries.
        $log = AuditLog::query()->where('action', 'buat')->sole();

        $this->assertSame('manager', $log->after_value['peran']);
    }

    public function test_revoked_manager_live_session_is_terminated(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The Manager signs in for real, so the database session driver
        // writes a session row bound to it.
        $this->post('/signin', [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $managerSession = session()->getId();

        $this->assertAuthenticatedAs($manager);
        $this->assertDatabaseHas('sessions', ['id' => $managerSession, 'user_id' => $manager->id]);

        // The Owner signs in on another device: the test client never
        // resends cookies, so this request starts a session of its own.
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->post('/signin', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.dashboard'));

        $ownerSession = session()->getId();

        $this->withCookies([session()->getName() => $ownerSession])
            ->post(route('owner.managers.revoke', $manager))
            ->assertRedirect(route('owner.managers.index'));

        // The revoked account's session row is gone, not merely marked.
        $this->assertDatabaseMissing('sessions', ['id' => $managerSession]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $manager->id]);

        // And the cookie it carried no longer authenticates anybody. The
        // session data and the resolved guard are cleared first: they still
        // hold the previous request's state, and a real request always
        // starts with a session read from the database and a guard that has
        // resolved nothing yet.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->withCookies([session()->getName() => $managerSession])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_owner_cannot_revoke_their_own_account(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The policy refuses every target that is not a Manager account, so
        // the Owner's own account is out of the Owner's reach.
        $this->actingAs($owner);

        $this->assertFalse(Gate::allows('manage-managers', [$owner]));

        // The route exists — a Manager account is revoked through it — so
        // the 403 below comes from the policy, not from a missing route.
        $this->post(route('owner.managers.revoke', $owner))->assertForbidden();
        $this->post(route('owner.managers.reactivate', $owner))->assertForbidden();

        $this->assertSame(AccountStatus::Aktif, $owner->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_concurrent_duplicate_email_surfaces_as_an_inline_validation_error(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $event = 'eloquent.creating: '.User::class;

        // Another request commits the same account while this request is
        // inserting: the form validation cannot see it, only the database
        // index can. The conflict is forced at the index level.
        User::creating(function () {
            DB::table('users')->insert([
                'nama' => 'Rina Manager',
                'email' => 'sari@tendaroder.test',
                'telepon' => '089999999999',
                'password' => 'hashed-password',
                'peran' => 'manager',
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());
        } finally {
            Event::forget($event);
        }

        // The database rejected the second insert, so the response is an
        // ordinary inline validation error and never a 500.
        $response->assertRedirect(route('owner.managers.create'));
        $response->assertSessionHasErrors(['email' => 'Email sudah terdaftar']);

        // The failed attempt left no account behind: the transaction rolled
        // the conflicting row back with it.
        $this->assertSame(0, User::query()->where('email', 'sari@tendaroder.test')->count());

        // The error is an ordinary inline one, in both languages.
        $this->withSessionCookie()->get(route('owner.managers.create'))
            ->assertOk()
            ->assertSeeInOrder(['Email sudah terdaftar', 'This email is already registered']);
    }

    public function test_an_integrity_violation_on_another_index_is_rethrown(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $existing = User::factory()->create();

        $event = 'eloquent.creating: '.User::class;

        User::creating(function (User $user) use ($existing) {
            $user->id = $existing->id;
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload());

            $this->fail('The database failure was swallowed.');
        } catch (QueryException $exception) {
            // An integrity violation, but on the primary key — not on one of
            // the two unique indexes the form knows about.
            $this->assertSame('23000', (string) $exception->getCode());
            $this->assertStringContainsString('PRIMARY', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());
    }

    public function test_manager_account_fields_are_normalised_before_storage(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'email' => ' Sari@Tendaroder.Test ',
            'telepon' => '0812-333-444',
        ]))->assertRedirect(route('owner.managers.index'));

        $manager = User::query()->where('email', 'sari@tendaroder.test')->sole();

        // The stored values are the normalised ones: the email is lower-cased
        // and trimmed, the phone keeps its digits only.
        $this->assertSame('sari@tendaroder.test', $manager->email);
        $this->assertSame('0812333444', $manager->telepon);

        // The normalisation happens before the unique check, so the
        // punctuated spelling is the same account as the stored one.
        $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812333444',
        ]))->assertSessionHasErrors(['email', 'telepon']);

        $this->assertSame(1, User::query()->where('peran', Role::Manager)->count());
    }

    public function test_empty_manager_list_shows_belum_ada_manager(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->actingAs($owner)->get(route('owner.managers.index'))
            ->assertOk()
            ->assertSee('Belum ada manager.');
    }

    public function test_an_over_long_value_is_rejected_inline(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // The columns are `varchar(255)`: an over-length value is refused by
        // the form, with the bilingual copy, and never reaches the database
        // as a 500.
        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'nama' => str_repeat('S', 300),
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());

        $this->withSessionCookie()->get(route('owner.managers.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nama maksimal 255 karakter',
                'The name may be at most 255 characters',
            ]);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'email' => str_repeat('a', 250).'@tendaroder.test',
        ]));

        $response->assertSessionHasErrors(['email' => 'Email maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());

        $this->withSessionCookie()->get(route('owner.managers.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Email maksimal 255 karakter',
                'The email may be at most 255 characters',
            ]);

        $response = $this->actingAs($owner)->post(route('owner.managers.create'), $this->validManagerPayload([
            'telepon' => str_repeat('8', 300),
        ]));

        $response->assertSessionHasErrors(['telepon' => 'Nomor telepon maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Manager)->count());

        $this->withSessionCookie()->get(route('owner.managers.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nomor telepon maksimal 255 karakter',
                'The phone number may be at most 255 characters',
            ]);
    }

    public function test_revoking_an_already_revoked_manager_writes_no_audit_row(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create([
            'peran' => Role::Manager,
            'status' => AccountStatus::Nonaktif,
        ]);

        // A live session of the account: a revocation that changes nothing
        // must not terminate it either.
        DB::table('sessions')->insert([
            'id' => 'revoked-manager-session',
            'user_id' => $manager->id,
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($owner)->post(route('owner.managers.revoke', $manager));

        // The guard redirects back silently: there is no change, so there is
        // nothing to audit and no session to terminate.
        $response->assertRedirect(route('owner.managers.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(AccountStatus::Nonaktif, $manager->refresh()->accountStatus());
        $this->assertDatabaseHas('sessions', ['id' => 'revoked-manager-session', 'user_id' => $manager->id]);
    }

    public function test_reactivating_an_already_active_manager_writes_no_audit_row(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($owner)->post(route('owner.managers.reactivate', $manager));

        // The guard redirects back silently: there is no change, so there is
        // nothing to audit.
        $response->assertRedirect(route('owner.managers.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(AccountStatus::Aktif, $manager->refresh()->accountStatus());
    }

    /**
     * A manager-creation payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validManagerPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Sari Wijaya',
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812-333-444',
            'password_awal' => 'rahasia-panjang',
            'password_awal_confirmation' => 'rahasia-panjang',
        ], $overrides);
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
