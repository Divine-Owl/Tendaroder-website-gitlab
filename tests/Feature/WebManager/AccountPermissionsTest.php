<?php

namespace Tests\Feature\WebManager;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Web Manager — the Staff account's module toggles.
 *
 * The screen edits two facts of a Staff account: its sub-class and its
 * module toggles. The Web Manager may grant at the Manager level, because it
 * may mint a Manager (ruling R3) — but the Manager's own screen keeps the
 * strict ceiling.
 */
class AccountPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_the_manager_ceiling_is_unchanged(): void
    {
        // The trait's ceiling became extendable, so the Web Manager's own
        // request may override it. This is the proof that the override did
        // not reach the Manager's screen: the ceiling still compares the
        // granted ability with the actor's own capability, and it still
        // refuses one the actor does not hold.
        $manager = $this->scopedManager();

        $response = $this->actingAs($manager)->post(route('manager.staff.create'), [
            'nama' => 'Sari Wijaya',
            'email' => 'sari@tendaroder.test',
            'telepon' => '0812-333-444',
            'password_awal' => 'rahasia-panjang',
            'password_awal_confirmation' => 'rahasia-panjang',
            'sub_kelas_staff' => StaffSubclass::Keuangan->value,
            'izin_modul' => [
                Module::Event->value => ['read' => '1', 'write' => '0'],
                // Writing on `content` is above this Manager's own level.
                Module::Content->value => ['read' => '1', 'write' => '1'],
            ],
        ]);

        // The message names the ceiling, so the refusal provably came from
        // the capability comparison and not from another rule.
        $response->assertSessionHasErrors([
            'izin_modul' => 'Anda tidak dapat memberi izin di atas level Anda sendiri',
        ]);

        $this->assertSame(0, User::query()->where('peran', Role::Staff)->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_staff_accounts_toggles_can_be_changed_and_are_audited(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'nama' => 'Sari Wijaya',
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        $response = $this->actingAs($webManager)->post(
            route('admin.users.permissions.update', $staff),
            [
                'sub_kelas_staff' => StaffSubclass::AdminEvent->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '1'],
                    Module::Vendor->value => ['read' => '1', 'write' => '0'],
                ],
            ],
        );

        $response->assertRedirect(route('admin.users.index'));

        $staff->refresh();

        // The two editable facts changed and took their ratified shape.
        $this->assertSame(StaffSubclass::AdminEvent, $staff->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => true],
            Module::Vendor->value => ['read' => true, 'write' => false],
        ], $staff->izin_modul);

        $log = AuditLog::query()->where('action', 'ubah')->sole();

        // The actor is the Web Manager that made the change, never the
        // account whose permissions were changed.
        $this->assertSame($webManager->id, $log->actor_id);
        $this->assertSame(Role::WebManager, $log->actor_role);
        $this->assertSame('ubah', $log->action);
        $this->assertSame('akun', $log->entity);
        $this->assertSame($staff->id, $log->entity_id);

        // The row records the values as they were before the change.
        $this->assertSame([
            'sub_kelas_staff' => StaffSubclass::Keuangan->value,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ], $log->before_value);

        // And the values as applied.
        $this->assertSame([
            'sub_kelas_staff' => StaffSubclass::AdminEvent->value,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
                Module::Vendor->value => ['read' => true, 'write' => false],
            ],
        ], $log->after_value);
    }

    #[DataProvider('nonStaffRoles')]
    public function test_the_toggles_screen_refuses_a_client_and_a_manager_target(Role $role): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // The target carries a sub-class and a permission map on purpose, so
        // a change is detectable: the columns exist for every account, and a
        // crafted request must leave them exactly as they were.
        $target = User::factory()->create([
            'peran' => $role,
            'sub_kelas_staff' => StaffSubclass::Marketing,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => false],
            ],
        ]);

        // The screen edits a Staff account's toggles only: a crafted URL
        // gets a 403, on the form and on the submit alike.
        $this->actingAs($webManager)
            ->get(route('admin.users.permissions.edit', $target))
            ->assertForbidden();

        $this->actingAs($webManager)
            ->post(route('admin.users.permissions.update', $target), [
                'sub_kelas_staff' => StaffSubclass::AdminEvent->value,
                'izin_modul' => [
                    Module::Event->value => ['read' => '1', 'write' => '1'],
                ],
            ])
            ->assertForbidden();

        $target->refresh();

        $this->assertSame($role, $target->role());
        $this->assertSame(StaffSubclass::Marketing, $target->staffSubclass());
        $this->assertSame([
            Module::Event->value => ['read' => true, 'write' => false],
        ], $target->izin_modul);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * The two kinds that hold no toggles.
     *
     * @return array<string, array{Role}>
     */
    public static function nonStaffRoles(): array
    {
        return [
            'client' => [Role::Client],
            'manager' => [Role::Manager],
        ];
    }

    /**
     * A Manager whose module capabilities are narrower than a full Manager's.
     *
     * The role matrix has no scoped Manager yet, so the ceiling rule is
     * exercised with this double: the check compares the requested ability
     * with the actor's own capability, and the comparison must refuse an
     * ability the actor does not hold.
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
}

/**
 * A Manager whose module capabilities are narrower than a full Manager's.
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
