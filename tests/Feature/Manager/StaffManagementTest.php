<?php

namespace Tests\Feature\Manager;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Http\Requests\Manager\StoreStaffRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\GenericUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

class StaffManagementTest extends TestCase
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

    public function test_manager_sees_the_staff_list_with_sub_class_and_status(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'nama' => 'Sari Wijaya',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($manager)->get(route('manager.staff.index'));

        $response->assertOk()
            ->assertSee('Sari Wijaya')
            ->assertSee($staff->email)
            ->assertSee('Keuangan')
            ->assertSee('Aktif');
    }

    public function test_manager_creates_a_staff_account_with_sub_class_and_module_toggles(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            // A crafted payload may not lift the account above Staff: the
            // request never accepts `peran` at all, so the field is ignored.
            'peran' => Role::Manager->value,
        ]));

        $response->assertRedirect(route('manager.staff.index'));

        $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame(Role::Staff, $staff->role());
        $this->assertSame(AccountStatus::Aktif, $staff->accountStatus());
        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());
        // The stored toggles are the ratified shape: one key per module,
        // each holding a read and a write boolean.
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
            Module::Vendor->value => ['read' => true, 'write' => true],
        ], $staff->izin_modul);
        // The typed password is hashed on its way into the database.
        $this->assertTrue(Hash::check('rahasia-panjang', $staff->password));

        // The Manager sets the initial password; the staff account must
        // replace it at its first sign-in.
        $this->assertTrue($staff->mustChangePassword());
    }

    public function test_new_staff_account_is_written_to_the_audit_log_with_action_buat(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());

        $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();
        $log = AuditLog::query()->where('action', 'buat')->sole();

        // The new Staff account is the actor of its own creation audit.
        $this->assertSame($staff->id, $log->actor_id);
        $this->assertSame(Role::Staff, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($staff->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'nama' => 'Sari Wijaya',
            'peran' => 'staff',
            'sub_kelas_staff' => 'keuangan',
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
                Module::Vendor->value => ['read' => true, 'write' => true],
            ],
            'status' => 'aktif',
            'harus_ganti_password' => true,
        ], $log->after_value);

        // The payload is stored verbatim, so no credential may reach it.
        $this->assertArrayNotHasKey('password_awal', $log->after_value);
        $this->assertStringNotContainsString('rahasia-panjang', (string) json_encode($log->after_value));
    }

    public function test_new_staff_first_signin_is_forced_to_change_password(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());

        $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();

        // The dashboard is unreachable while the initial password stands.
        $this->actingAs($staff)->get(route('dashboard'))
            ->assertRedirect(route('password.awal.edit'));

        // The change screen is the only way through.
        $this->actingAs($staff)->post(route('password.awal.update'), [
            'password_awal' => 'baru-panjang-aman',
            'password_awal_confirmation' => 'baru-panjang-aman',
        ])->assertRedirect(route('dashboard'));

        $staff->refresh();

        $this->assertFalse($staff->mustChangePassword());
        $this->assertTrue(Hash::check('baru-panjang-aman', $staff->password));

        // The change is audited with the flag in both halves.
        $log = AuditLog::query()->where('action', 'ubah')->where('entity', 'akun')->sole();
        $this->assertArrayHasKey('harus_ganti_password', $log->before_value);
        $this->assertSame('diganti', $log->after_value['kata_sandi']);
    }

    public function test_revoke_sets_the_account_nonaktif_and_never_deletes_it(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $response = $this->actingAs($manager)->post(route('manager.staff.revoke', $staff));

        $response->assertRedirect(route('manager.staff.index'));

        $staff->refresh();

        $this->assertSame(AccountStatus::Nonaktif, $staff->accountStatus());
        // The row survives the revocation, and so does the data it carries.
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'status' => 'nonaktif']);
        $this->assertSame(StaffSubclass::Marketing, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
        ], $staff->izin_modul);
    }

    public function test_revoke_is_written_to_the_audit_log_with_action_revoke(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create(['peran' => Role::Staff]);

        $this->actingAs($manager)->post(route('manager.staff.revoke', $staff));

        $log = AuditLog::query()->where('action', 'revoke')->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('revoke', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($staff->id, $log->entity_id);
        $this->assertSame(['status' => 'aktif'], $log->before_value);
        $this->assertSame(['status' => 'nonaktif'], $log->after_value);
    }

    public function test_revoke_terminates_the_revoked_accounts_live_session(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::AdminEvent,
        ]);

        // The Staff account signs in for real, so the database session
        // driver writes a session row bound to it.
        $this->post('/signin', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $staffSession = session()->getId();

        $this->assertAuthenticatedAs($staff);
        $this->assertDatabaseHas('sessions', ['id' => $staffSession, 'user_id' => $staff->id]);

        // The Manager signs in on another device: the test client never
        // resends cookies, so this request starts a session of its own.
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->post('/signin', [
            'email' => $manager->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $managerSession = session()->getId();

        $this->withCookies([session()->getName() => $managerSession])
            ->post(route('manager.staff.revoke', $staff))
            ->assertRedirect(route('manager.staff.index'));

        // The revoked account's session row is gone, not merely marked.
        $this->assertDatabaseMissing('sessions', ['id' => $staffSession]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $staff->id]);

        // And the cookie it carried no longer authenticates anybody. The
        // session data and the resolved guard are cleared first: they still
        // hold the previous request's state, and a real request always
        // starts with a session read from the database and a guard that has
        // resolved nothing yet.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->withCookies([session()->getName() => $staffSession])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_reactivate_restores_the_account(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Nonaktif,
        ]);

        $response = $this->actingAs($manager)->post(route('manager.staff.reactivate', $staff));

        $response->assertRedirect(route('manager.staff.index'));

        $staff->refresh();

        $this->assertSame(AccountStatus::Aktif, $staff->accountStatus());
        $this->assertDatabaseHas('users', ['id' => $staff->id, 'status' => 'aktif']);

        // The audit vocabulary has no separate "reactivate" action: `ubah`
        // is the correct mapping.
        $log = AuditLog::query()->where('action', 'ubah')->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($staff->id, $log->entity_id);
        $this->assertSame(['status' => 'nonaktif'], $log->before_value);
        $this->assertSame(['status' => 'aktif'], $log->after_value);
    }

    public function test_reactivated_staff_can_sign_in_again(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Nonaktif,
        ]);

        // A revoked account may not sign in.
        $this->post('/signin', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($manager)->post(route('manager.staff.reactivate', $staff));

        $response = $this->post('/signin', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
    }

    public function test_manager_cannot_open_the_staff_screen(): void
    {
        // A guest is sent to the sign-in page.
        $this->get(route('manager.staff.index'))->assertRedirect(route('login'));

        // An authenticated account outside the Manager role gets a 403.
        foreach ([Role::Client, Role::Staff] as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->actingAs($user)->get(route('manager.staff.index'))->assertForbidden();
            $this->actingAs($user)->get(route('manager.staff.create'))->assertForbidden();
        }
    }

    public function test_manager_cannot_revoke_the_owner_or_another_manager(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $otherManager = User::factory()->create(['peran' => Role::Manager]);

        foreach ([$owner, $otherManager] as $target) {
            $this->actingAs($manager)->post(route('manager.staff.revoke', $target))->assertForbidden();
            $this->actingAs($manager)->post(route('manager.staff.reactivate', $target))->assertForbidden();
        }

        $this->assertSame(AccountStatus::Aktif, $owner->refresh()->accountStatus());
        $this->assertSame(AccountStatus::Aktif, $otherManager->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_manager_cannot_grant_module_access_above_their_own_level(): void
    {
        // The data model cannot yet express a Manager with a narrower scope,
        // so the actor is a double that holds fewer capabilities than a full
        // Manager. The rule is a capability comparison, not a hardcoded
        // "a Manager may grant anything".
        $manager = $this->scopedManager();

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'izin_modul' => [
                Module::Event->value => ['read' => '1', 'write' => '0'],
                // Writing on `content` is above this Manager's own level.
                Module::Content->value => ['read' => '1', 'write' => '1'],
            ],
        ]));

        // The message names the ceiling, so the refusal provably came from
        // the capability comparison and not from another rule.
        $response->assertSessionHasErrors([
            'izin_modul' => 'Anda tidak dapat memberi izin di atas level Anda sendiri',
        ]);

        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_scoped_manager_may_grant_an_access_it_holds(): void
    {
        $manager = $this->scopedManager();

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'izin_modul' => [
                // This Manager holds `event` read and write.
                Module::Event->value => ['read' => '1', 'write' => '1'],
            ],
        ]));

        // The rule compares, it does not refuse every grant: the access the
        // actor holds itself is accepted.
        $response->assertRedirect(route('manager.staff.index'))
            ->assertSessionHasNoErrors();

        $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
        ], $staff->izin_modul);
    }

    public function test_the_ceiling_rule_fails_closed_when_the_actor_is_not_a_user(): void
    {
        // The gate and the policy's typed signature guarantee a `User` actor
        // in every request that reaches the rule, so the rule is exercised
        // on its own: an actor of an unexpected shape must close the
        // ceiling, never open it.
        $request = StoreStaffRequest::create('/manager/staff/create', 'POST', $this->validStaffPayload());
        $request->setUserResolver(fn () => new GenericUser(['id' => 1]));

        $validator = Validator::make($request->all(), $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'Anda tidak dapat memberi izin di atas level Anda sendiri',
            $validator->errors()->first('izin_modul'),
        );
    }

    public function test_duplicate_email_on_staff_creation_shows_an_error(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        User::factory()->create(['email' => 'sari@tendaroder.test']);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());

        // The failed attempt lands on the form, wherever it was posted from.
        $response->assertRedirect(route('manager.staff.create'));
        $response->assertSessionHasErrors('email');
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());

        // The error is shown on the form, in both languages.
        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder(['Email sudah terdaftar', 'This email is already registered']);
    }

    public function test_an_invalid_sub_class_shows_the_english_companion(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'sub_kelas_staff' => 'bukan-sub-kelas',
        ]))->assertSessionHasErrors(['sub_kelas_staff' => 'Sub-kelas tidak valid']);

        // The Indonesian line comes first, the English companion beneath it.
        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder(['Sub-kelas tidak valid', 'The sub-class is not valid']);
    }

    public function test_empty_staff_list_shows_belum_ada_staff(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $this->actingAs($manager)->get(route('manager.staff.index'))
            ->assertOk()
            ->assertSee('Belum ada staff.');
    }

    public function test_staff_creation_rolls_back_when_the_audit_write_fails(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $event = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the account row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            Event::forget($event);
        }

        // The account row and the audit row commit together or not at all: a
        // live account whose creation was never audited is exactly what the
        // audit log exists to prevent.
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_creation_requires_a_phone_number(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $payload = $this->validStaffPayload();

        unset($payload['telepon']);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $payload);

        $response->assertSessionHasErrors('telepon');
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
    }

    public function test_staff_creation_rejects_an_unknown_module_key(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'izin_modul' => [
                // `admin` is not one of the five known keys.
                'admin' => ['read' => '1'],
            ],
        ]));

        // The unknown key is rejected by validation, never stored.
        $response->assertSessionHasErrors([
            'izin_modul' => 'Hanya modul Event, Vendor, Anggaran, Laporan, dan Konten yang diizinkan',
        ]);
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
    }

    public function test_staff_creation_rejects_an_unknown_module_ability(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'izin_modul' => [
                Module::Event->value => ['read' => '1', 'delete' => '1'],
            ],
        ]));

        $response->assertSessionHasErrors('izin_modul.event');
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
    }

    public function test_staff_creation_rejects_a_mismatched_password_confirmation(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'password_awal_confirmation' => 'rahasia-panjang-lain',
        ]));

        $response->assertSessionHasErrors('password_awal_confirmation');
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
    }

    public function test_an_over_long_value_is_rejected_inline(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The columns are `varchar(255)`: an over-length value is refused by
        // the form, with the bilingual copy, and never reaches the database
        // as a 500.
        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'nama' => str_repeat('S', 300),
        ]));

        $response->assertSessionHasErrors(['nama' => 'Nama maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());

        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nama maksimal 255 karakter',
                'The name may be at most 255 characters',
            ]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'email' => str_repeat('a', 250).'@tendaroder.test',
        ]));

        $response->assertSessionHasErrors(['email' => 'Email maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());

        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Email maksimal 255 karakter',
                'The email may be at most 255 characters',
            ]);

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload([
            'telepon' => str_repeat('8', 300),
        ]));

        $response->assertSessionHasErrors(['telepon' => 'Nomor telepon maksimal 255 karakter']);
        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());

        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder([
                'Nomor telepon maksimal 255 karakter',
                'The phone number may be at most 255 characters',
            ]);
    }

    public function test_a_concurrent_duplicate_email_surfaces_as_an_inline_validation_error(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        $event = 'eloquent.creating: '.User::class;

        // Another request commits the same account while this request is
        // inserting: the form validation cannot see it, only the database
        // index can. The conflict is forced at the index level.
        User::creating(function () {
            DB::table('users')->insert([
                'nama' => 'Sari Wijaya',
                'email' => 'sari@tendaroder.test',
                'telepon' => '087777777777',
                'password' => 'hashed-password',
                'peran' => 'staff',
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        try {
            $response = $this->actingAs($manager)->post(route('manager.staff.create'), $this->validStaffPayload());
        } finally {
            Event::forget($event);
        }

        // The database rejected the second insert, so the response is an
        // ordinary inline validation error and never a 500.
        $response->assertRedirect(route('manager.staff.create'));
        $response->assertSessionHasErrors(['email' => 'Email sudah terdaftar']);

        // The failed attempt left no account behind: the transaction rolled
        // the conflicting row back with it.
        $this->assertSame(0, User::query()->where('email', 'sari@tendaroder.test')->count());

        // The error is an ordinary inline one, in both languages.
        $this->withSessionCookie()->get(route('manager.staff.create'))
            ->assertOk()
            ->assertSeeInOrder(['Email sudah terdaftar', 'This email is already registered']);
    }

    public function test_revoking_an_already_revoked_account_writes_no_audit_row(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Nonaktif,
        ]);

        // A live session of the account: a revocation that changes nothing
        // must not terminate it either.
        DB::table('sessions')->insert([
            'id' => 'revoked-staff-session',
            'user_id' => $staff->id,
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $response = $this->actingAs($manager)->post(route('manager.staff.revoke', $staff));

        // The guard redirects back silently: there is no change, so there is
        // nothing to audit and no session to terminate.
        $response->assertRedirect(route('manager.staff.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(AccountStatus::Nonaktif, $staff->refresh()->accountStatus());
        $this->assertDatabaseHas('sessions', ['id' => 'revoked-staff-session', 'user_id' => $staff->id]);
    }

    public function test_reactivating_an_already_active_account_writes_no_audit_row(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create(['peran' => Role::Staff]);

        $response = $this->actingAs($manager)->post(route('manager.staff.reactivate', $staff));

        // The guard redirects back silently: there is no change, so there is
        // nothing to audit.
        $response->assertRedirect(route('manager.staff.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame(AccountStatus::Aktif, $staff->refresh()->accountStatus());
    }

    /**
     * A staff-creation payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validStaffPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Sari Wijaya',
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812-333-444',
            'password_awal' => 'rahasia-panjang',
            'password_awal_confirmation' => 'rahasia-panjang',
            'sub_kelas_staff' => StaffSubclass::Keuangan->value,
            'izin_modul' => [
                Module::Event->value => ['read' => '1', 'write' => '0'],
                Module::Vendor->value => ['read' => '1', 'write' => '1'],
            ],
        ], $overrides);
    }

    /**
     * A Manager whose module capabilities are narrower than a full Manager's.
     *
     * The role matrix has no scoped Manager yet, so the ceiling rule is
     * exercised with this double: the check compares the requested ability
     * with the actor's own capability, and the comparison must refuse an
     * ability the actor does not hold — and accept one it does.
     */
    private function scopedManager(): ScopedManager
    {
        $manager = new ScopedManager;
        $manager->nama = 'Manager Terbatas';
        $manager->email = 'manager-terbatas@tendaroder.test';
        $manager->telepon = '089999999999';
        $manager->password = 'rahasia-panjang';
        $manager->peran = Role::Manager;
        $manager->status = AccountStatus::Aktif;

        return $manager;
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

/**
 * A Manager whose module capabilities are narrower than a full Manager's.
 *
 * The role matrix has no scoped Manager yet, so the ceiling rule is
 * exercised with this double: the check compares the requested ability with
 * the actor's own capability, and the comparison must refuse an ability
 * the actor does not hold.
 */
final class ScopedManager extends User
{
    /**
     * The abilities this actor holds, as `module:ability` pairs.
     *
     * @var list<string>
     */
    public array $held = [
        'event:read',
        'event:write',
        'vendor:read',
        'vendor:write',
        'budgeting:read',
        'budgeting:write',
        'content:read',
    ];

    /**
     * Whether this actor holds the given module ability.
     */
    public function moduleCapability(Module $module, string $ability): bool
    {
        return in_array($module->value.':'.$ability, $this->held, true);
    }
}
