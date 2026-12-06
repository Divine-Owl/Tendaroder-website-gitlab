<?php

namespace Tests\Feature\Schema;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The columns the spec mandates for the `users` table (concept/09-data-model.md),
     * plus the two two-factor columns of the Web Manager account
     * (concept/03-account-system.md — "Akun Web Manager wajib 2FA") and the
     * temporary-password flag the account management adds (task 41: the
     * account must change its first password at its first sign-in).
     *
     * @var list<string>
     */
    private const SPEC_COLUMNS = [
        'id',
        'nama',
        'email',
        'telepon',
        'password',
        'peran',
        'status',
        'sub_kelas_staff',
        'izin_modul',
        'two_factor_secret',
        'two_factor_confirmed_at',
        'harus_ganti_password',
        'is_aio',
        // The vendor record a vendor account belongs to (owner decision
        // 2026-11-09 — vendors are records and users).
        'vendor_id',
        'created_at',
        'updated_at',
    ];

    public function test_users_table_has_the_spec_columns(): void
    {
        $columns = Schema::getColumnListing('users');
        sort($columns);

        $expected = self::SPEC_COLUMNS;
        sort($expected);

        $this->assertSame($expected, $columns);

        // The skeleton columns the spec does not define must be gone.
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));
    }

    public function test_email_is_unique(): void
    {
        DB::table('users')->insert($this->row(['email' => 'sama@tendaroder.test']));

        $this->expectException(QueryException::class);

        DB::table('users')->insert($this->row(['email' => 'sama@tendaroder.test']));
    }

    public function test_telepon_is_unique(): void
    {
        DB::table('users')->insert($this->row(['telepon' => '081200000000']));

        $this->expectException(QueryException::class);

        DB::table('users')->insert($this->row(['telepon' => '081200000000']));
    }

    public function test_peran_rejects_a_value_outside_the_five_roles(): void
    {
        foreach (['client', 'staff', 'manager', 'owner', 'web_manager'] as $peran) {
            DB::table('users')->insert($this->row(['peran' => $peran]));
        }

        $this->assertSame(5, DB::table('users')->count());

        $this->expectException(QueryException::class);

        DB::table('users')->insert($this->row(['peran' => 'superadmin']));
    }

    public function test_izin_modul_round_trips_as_an_array(): void
    {
        $izin = [
            'event' => ['read' => true, 'write' => false],
            'vendor' => ['read' => true, 'write' => true],
        ];

        $user = User::factory()->create(['izin_modul' => $izin]);

        $this->assertSame($izin, $user->fresh()->izin_modul);
        $this->assertSame(
            $izin,
            json_decode(DB::table('users')->where('id', $user->id)->value('izin_modul'), true),
        );
    }

    public function test_password_is_never_stored_in_plaintext(): void
    {
        $user = User::factory()->create(['password' => 'rahasia-sekali']);

        $stored = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertNotSame('rahasia-sekali', $stored);
        $this->assertTrue(Hash::check('rahasia-sekali', $stored));
    }

    public function test_role_staff_subclass_and_account_status_are_cast_to_enums(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'status' => AccountStatus::Aktif,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
        ]);

        $this->assertSame(Role::Staff, $staff->role());
        $this->assertSame(AccountStatus::Aktif, $staff->accountStatus());
        $this->assertSame(StaffSubclass::Keuangan, $staff->staffSubclass());
        $this->assertSame(StaffSubclass::Keuangan, $staff->fresh()->staffSubclass());

        $client = User::factory()->create();

        $this->assertSame(Role::Client, $client->role());
        $this->assertNull($client->staffSubclass());
    }

    public function test_staff_module_permission_reads_only_its_own_izin_modul_toggles(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
                Module::Vendor->value => ['read' => true, 'write' => false],
            ],
        ]);

        $this->assertTrue($staff->staffModulePermission(Module::Event, 'read'));
        $this->assertTrue($staff->staffModulePermission(Module::Event, 'write'));
        $this->assertTrue($staff->staffModulePermission(Module::Vendor, 'read'));
        $this->assertFalse($staff->staffModulePermission(Module::Vendor, 'write'));

        // Modules absent from this staff's own toggles grant nothing.
        $this->assertFalse($staff->staffModulePermission(Module::Budgeting, 'read'));
        $this->assertFalse($staff->staffModulePermission(Module::Budgeting, 'write'));

        $withoutToggles = User::factory()->create(['peran' => Role::Staff, 'izin_modul' => null]);

        $this->assertFalse($withoutToggles->staffModulePermission(Module::Event, 'read'));
        $this->assertFalse($withoutToggles->staffModulePermission(Module::Event, 'write'));
    }

    /**
     * Build a raw `users` row, generating distinct unique values per call.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function row(array $overrides = []): array
    {
        static $sequence = 0;
        $sequence++;

        return array_merge([
            'nama' => "Pengguna {$sequence}",
            'email' => "pengguna{$sequence}@tendaroder.test",
            'telepon' => sprintf('0812%08d', $sequence),
            'password' => Hash::make('rahasia'),
            'peran' => 'client',
            'status' => 'aktif',
            'sub_kelas_staff' => null,
            'izin_modul' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }
}
