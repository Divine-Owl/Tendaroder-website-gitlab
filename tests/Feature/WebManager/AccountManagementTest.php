<?php

namespace Tests\Feature\WebManager;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Web Manager — the account screens (concept/pages/web-manager.md:119-129).
 *
 * The Web Manager lists every Client, Staff and Manager account, creates the
 * three kinds, revokes, reactivates and resets them. The Owner and another
 * Web Manager are outside its reach: the policy refuses the target, so a
 * crafted URL cannot reach them.
 */
class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver, which never keeps
        // a session between two requests. The screen's own notices and the
        // session rows this task ends are read back on a later request, so
        // the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_the_list_shows_clients_staff_and_managers_only(): void
    {
        $webManager = User::factory()->create([
            'peran' => Role::WebManager,
            'email' => 'web@tendaroder.test',
        ]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'email' => 'staff@tendaroder.test',
        ]);

        $manager = User::factory()->create([
            'peran' => Role::Manager,
            'email' => 'manager@tendaroder.test',
        ]);

        // Two accounts the screen must never name: the Owner's and the Web
        // Manager's own.
        $owner = User::factory()->create([
            'peran' => Role::Owner,
            'email' => 'owner@tendaroder.test',
        ]);

        $response = $this->actingAs($webManager)->get(route('admin.users.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        foreach ([$client, $staff, $manager] as $account) {
            $this->assertTrue(
                $this->rowFor($html, $account) !== '',
                'The account row is missing from the list.',
            );
        }

        $this->assertFalse(
            str_contains($html, $owner->email),
            'The list shows the Owner account.',
        );

        $this->assertFalse(
            str_contains($html, $webManager->email),
            'The list shows the Web Manager account.',
        );
    }

    public function test_the_last_sign_in_is_the_newest_masuk_row(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $never = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'baru@tendaroder.test',
        ]);

        $this->insertMasukRow($client, '2026-03-01 08:00:00');
        $this->insertMasukRow($client, '2026-03-05 09:30:00');

        $response = $this->actingAs($webManager)->get(route('admin.users.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());
        $row = $this->rowFor($html, $client);

        $this->assertTrue(
            str_contains($row, '05/03/2026 09:30'),
            'The newest masuk row is not the sign-in the list shows.',
        );

        $this->assertFalse(
            str_contains($row, '01/03/2026'),
            'The list shows the older masuk row instead of the newest one.',
        );

        // An account that never signed in says so, in the active language.
        $neverRow = $this->rowFor($html, $never);

        $this->assertTrue(
            str_contains($neverRow, 'Belum pernah masuk'),
            'The never-signed-in cell is missing its Indonesian line.',
        );
    }

    public function test_a_client_can_be_created_and_is_audited(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload(),
        );

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $client = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame(Role::Client, $client->role());
        $this->assertSame(AccountStatus::Aktif, $client->accountStatus());

        // The first password is temporary: the account must replace it at its
        // first sign-in.
        $this->assertTrue(
            $client->mustChangePassword(),
            'The new account does not carry the temporary-password flag.',
        );

        // A Client carries no sub-class and no toggles.
        $this->assertNull($client->staffSubclass());
        $this->assertNull($client->izin_modul);

        // The creation is audited, and the actor is the Web Manager that made
        // it — every Web Manager action is logged with that role.
        $log = AuditLog::query()->where('action', 'buat')->sole();

        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame(Role::WebManager, $log->actor_role);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($client->id, $log->entity_id);
        $this->assertNull($log->before_value);

        $this->assertSame([
            'nama' => 'Sari Wijaya',
            'peran' => Role::Client->value,
            'status' => AccountStatus::Aktif->value,
            'sub_kelas_staff' => null,
            'izin_modul' => null,
        ], $log->after_value);

        // The password never reaches the audit log, neither in plaintext nor
        // hashed.
        $this->assertArrayNotHasKey('password', $log->after_value);
        $this->assertArrayNotHasKey('password_awal', $log->after_value);
        $this->assertFalse(
            str_contains((string) json_encode($log->after_value), 'rahasia-panjang'),
            'The audit row carries the password.',
        );
    }

    public function test_a_manager_can_be_created(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Manager->value,
            ]),
        );

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $manager = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame(Role::Manager, $manager->role());
        $this->assertSame(AccountStatus::Aktif, $manager->accountStatus());
        $this->assertTrue($manager->mustChangePassword());

        // A Manager holds every module through its role, so it carries no
        // sub-class and no toggles.
        $this->assertNull($manager->staffSubclass());
        $this->assertNull($manager->izin_modul);
    }

    public function test_a_staff_account_is_created_with_its_subclass_and_toggles(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Staff->value,
                'sub_kelas_staff' => StaffSubclass::Keuangan->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '1'],
                    Module::Vendor->value => ['read' => '1', 'write' => '1'],
                    Module::Budgeting->value => ['read' => '1', 'write' => '1'],
                    Module::Content->value => ['read' => '1', 'write' => '1'],
                ],
            ]),
        );

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $staff = User::query()->where('email', 'sari@tendaroder.test')->sole();

        $this->assertSame(Role::Staff, $staff->role());
        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());

        // The toggles take the ratified shape: one key per module, each
        // holding a read and a write boolean.
        //
        // A full write grant is accepted: the Web Manager may mint a Manager,
        // who holds every module write included, so the Manager level is its
        // ceiling — not its own read-only operational capability (ruling R3).
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
            Module::Vendor->value => ['read' => true, 'write' => true],
            Module::Budgeting->value => ['read' => true, 'write' => true],
            Module::Content->value => ['read' => true, 'write' => true],
        ], $staff->izin_modul);
    }

    public function test_a_crafted_role_is_refused(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        foreach ([Role::Owner->value, Role::WebManager->value] as $crafted) {
            $response = $this->actingAs($webManager)->post(
                route('admin.users.store'),
                $this->accountPayload([
                    'peran' => $crafted,
                    'email' => $crafted.'@tendaroder.test',
                ]),
            );

            $response->assertSessionHasErrors('peran');
        }

        // The allow-list is the authority: no account was minted.
        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_staff_payload_without_toggles_is_refused(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Staff->value,
                'sub_kelas_staff' => StaffSubclass::Keuangan->value,
            ]),
        );

        $response->assertSessionHasErrors('izin_modul');

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_client_payload_with_toggles_is_refused(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Client->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '0'],
                ],
            ]),
        );

        $response->assertSessionHasErrors('izin_modul');

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_an_unknown_module_or_ability_is_refused(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // An unknown module.
        $unknownModule = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Staff->value,
                'sub_kelas_staff' => StaffSubclass::Keuangan->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '0'],
                    'admin' => ['read' => '1'],
                ],
            ]),
        );

        $unknownModule->assertSessionHasErrors('izin_modul');

        // An unknown ability inside a known module.
        $unknownAbility = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'peran' => Role::Staff->value,
                'sub_kelas_staff' => StaffSubclass::Keuangan->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'delete' => '1'],
                ],
            ]),
        );

        $unknownAbility->assertSessionHasErrors('izin_modul.event');

        $this->assertSame(1, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_email_and_the_phone_are_normalised_and_unique(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'email' => '  Sari@Example.COM ',
                'telepon' => ' +62 (812) 333-444 ',
            ]),
        );

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $client = User::query()->where('email', 'sari@example.com')->sole();

        $this->assertSame('62812333444', $client->telepon);

        // The same account, typed differently, is an inline error — never a
        // 500 and never a second row.
        $duplicate = $this->actingAs($webManager)->post(
            route('admin.users.store'),
            $this->accountPayload([
                'email' => 'SARI@example.com',
                'telepon' => ' +62 (812) 333-444 ',
            ]),
        );

        $duplicate->assertSessionHasErrors(['email', 'telepon']);

        $this->assertSame(2, User::query()->count());
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_revoke_ends_the_sessions_and_is_audited(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $this->insertSession($client, 'session-one');
        $this->insertSession($client, 'session-two');

        $response = $this->actingAs($webManager)->post(route('admin.users.revoke', $client));

        $response->assertRedirect(route('admin.users.index'));

        $client->refresh();

        $this->assertSame(AccountStatus::Nonaktif, $client->accountStatus());

        $log = AuditLog::query()->where('action', 'revoke')->sole();

        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame(Role::WebManager, $log->actor_role);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($client->id, $log->entity_id);
        $this->assertSame(['status' => AccountStatus::Aktif->value], $log->before_value);
        $this->assertSame(['status' => AccountStatus::Nonaktif->value], $log->after_value);

        // The revoked account loses access immediately: every session it
        // holds ends here.
        $this->assertSame(0, DB::table('sessions')->where('user_id', $client->id)->count());
    }

    public function test_revoke_is_idempotent(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $this->actingAs($webManager)->post(route('admin.users.revoke', $client))
            ->assertRedirect(route('admin.users.index'));

        // The account is already revoked: there is no change to record, so
        // the second request writes no row.
        $this->actingAs($webManager)->post(route('admin.users.revoke', $client))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(1, AuditLog::query()->where('action', 'revoke')->count());
        $this->assertSame(AccountStatus::Nonaktif, $client->refresh()->accountStatus());
    }

    public function test_reactivate_is_an_ubah(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
            'status' => AccountStatus::Nonaktif,
        ]);

        $response = $this->actingAs($webManager)->post(route('admin.users.reactivate', $client));

        $response->assertRedirect(route('admin.users.index'));

        $client->refresh();

        $this->assertSame(AccountStatus::Aktif, $client->accountStatus());

        // The audit vocabulary has no separate "reactivate" action: `ubah`
        // on the `akun` entity is the correct mapping.
        $log = AuditLog::query()->where('action', 'ubah')->sole();

        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($client->id, $log->entity_id);
        $this->assertSame(['status' => AccountStatus::Nonaktif->value], $log->before_value);
        $this->assertSame(['status' => AccountStatus::Aktif->value], $log->after_value);
    }

    public function test_a_password_reset_sets_the_flag_and_ends_the_sessions(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $this->insertSession($client, 'session-one');

        $response = $this->actingAs($webManager)->post(
            route('admin.users.password.update', $client),
            [
                'password_awal' => 'kata-sandi-baru',
                'password_awal_confirmation' => 'kata-sandi-baru',
            ],
        );

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $client->refresh();

        $this->assertTrue(
            Hash::check('kata-sandi-baru', $client->password),
            'The reset did not set the new password.',
        );

        $this->assertTrue(
            $client->mustChangePassword(),
            'The reset did not set the temporary-password flag.',
        );

        $log = AuditLog::query()->where('action', 'ubah')->sole();

        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($client->id, $log->entity_id);
        $this->assertNull($log->before_value);

        // The row says the password was reset; it never carries the password
        // itself, neither in plaintext nor hashed.
        $this->assertSame([
            'password_awal_disetel' => true,
            'harus_ganti_password' => true,
        ], $log->after_value);

        $this->assertArrayNotHasKey('password', $log->after_value);
        $this->assertArrayNotHasKey('password_awal', $log->after_value);

        // A reset is what an operator does when a credential may be
        // compromised: the account's live sessions end now.
        $this->assertSame(0, DB::table('sessions')->where('user_id', $client->id)->count());
    }

    #[DataProvider('nonWebManagerRoles')]
    public function test_the_screens_are_closed_to_every_role_but_the_web_manager(Role $role): void
    {
        $actor = User::factory()->create(['peran' => $role]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.create'))->assertForbidden();

        $this->actingAs($actor)
            ->post(route('admin.users.store'), $this->accountPayload())
            ->assertForbidden();

        $this->actingAs($actor)->post(route('admin.users.revoke', $client))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.users.reactivate', $client))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.password.edit', $client))->assertForbidden();

        $this->actingAs($actor)->post(route('admin.users.password.update', $client), [
            'password_awal' => 'kata-sandi-baru',
            'password_awal_confirmation' => 'kata-sandi-baru',
        ])->assertForbidden();

        // No forged request changed anything, and none was audited.
        $this->assertSame(AccountStatus::Aktif, $client->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * The four roles the account screens are closed to.
     *
     * @return array<string, array{Role}>
     */
    public static function nonWebManagerRoles(): array
    {
        return [
            'owner' => [Role::Owner],
            'manager' => [Role::Manager],
            'staff' => [Role::Staff],
            'client' => [Role::Client],
        ];
    }

    public function test_a_guest_is_sent_to_the_sign_in_page(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_the_web_manager_cannot_revoke_an_owner_or_another_web_manager(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $owner = User::factory()->create([
            'peran' => Role::Owner,
            'email' => 'owner@tendaroder.test',
        ]);

        $other = User::factory()->create([
            'peran' => Role::WebManager,
            'email' => 'web2@tendaroder.test',
        ]);

        $this->actingAs($webManager)->post(route('admin.users.revoke', $owner))->assertForbidden();
        $this->actingAs($webManager)->post(route('admin.users.revoke', $other))->assertForbidden();

        $this->actingAs($webManager)
            ->post(route('admin.users.password.update', $owner), [
                'password_awal' => 'kata-sandi-baru',
                'password_awal_confirmation' => 'kata-sandi-baru',
            ])
            ->assertForbidden();

        // The two accounts are untouched.
        $this->assertSame(AccountStatus::Aktif, $owner->refresh()->accountStatus());
        $this->assertSame(AccountStatus::Aktif, $other->refresh()->accountStatus());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_get_never_mutates(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $client = User::factory()->create([
            'peran' => Role::Client,
            'email' => 'client@tendaroder.test',
        ]);

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'email' => 'staff@tendaroder.test',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $before = $this->accountRows();

        $this->actingAs($webManager)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($webManager)->get(route('admin.users.create'))->assertOk();
        $this->actingAs($webManager)->get(route('admin.users.permissions.edit', $staff))->assertOk();
        $this->actingAs($webManager)->get(route('admin.users.password.edit', $client))->assertOk();

        $this->assertSame($before, $this->accountRows());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * An account payload, with the given overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function accountPayload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Sari Wijaya',
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812-333-444',
            'peran' => Role::Client->value,
            'password_awal' => 'rahasia-panjang',
            'password_awal_confirmation' => 'rahasia-panjang',
        ], $overrides);
    }

    /**
     * A `masuk` audit row, with the given timestamp.
     *
     * The row is inserted with its own timestamp: the sign-in the list shows
     * is the newest `masuk` row, so the two rows have to be tellable apart.
     */
    private function insertMasukRow(User $user, string $timestamp): void
    {
        DB::table('audit_logs')->insert([
            'timestamp' => $timestamp,
            'actor_id' => $user->id,
            'actor_role' => $user->role()->value,
            'action' => 'masuk',
            'entity' => 'akun',
            'entity_id' => $user->id,
            'before_value' => null,
            'after_value' => null,
        ]);
    }

    /**
     * A live session row of an account.
     */
    private function insertSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'session-payload',
            'last_activity' => now()->timestamp,
        ]);
    }

    /**
     * The account rows, without the credential columns.
     *
     * The password hash never enters a comparison: a failing assertion must
     * not print it.
     *
     * @return array<int, array<string, mixed>>
     */
    private function accountRows(): array
    {
        return DB::table('users')
            ->select(['id', 'nama', 'email', 'peran', 'status', 'sub_kelas_staff', 'izin_modul', 'harus_ganti_password'])
            ->orderBy('id')
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();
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
     * The rendered table row of one account, or an empty string when no row
     * carries the account's email.
     *
     * The row is isolated so a presence assertion is about that account's row
     * and not about the whole page, where another row could satisfy it.
     */
    private function rowFor(string $content, User $account): string
    {
        foreach (explode('<tr', $this->html($content)) as $row) {
            if (str_contains($row, $account->email)) {
                return $row;
            }
        }

        return '';
    }
}
