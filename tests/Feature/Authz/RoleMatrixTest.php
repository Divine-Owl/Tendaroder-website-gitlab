<?php

namespace Tests\Feature\Authz;

use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleMatrixTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The gate names and the policy methods are two names for the same four
     * abilities (concept/02-roles-permissions.md, permission matrix).
     *
     * @var array<string, string>
     */
    private const ABILITY_POLICY_METHODS = [
        'manage-staff' => 'manageStaff',
        'manage-managers' => 'manageManagers',
        'manage-web-manager' => 'manageWebManager',
        'approve' => 'approve',
    ];

    public function test_manager_may_manage_staff(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::AdminEvent,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        // Opening staff administration at all.
        $this->assertAbility('manage-staff', true, $manager);

        // Managing this specific Staff account.
        $this->assertAbility('manage-staff', true, $manager, $staff);
    }

    public function test_manager_may_not_manage_another_manager(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $otherManager = User::factory()->create(['peran' => Role::Manager]);

        $this->assertAbility('manage-staff', false, $manager, $otherManager);
    }

    public function test_manager_may_not_manage_the_owner(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $this->assertAbility('manage-staff', false, $manager, $owner);
    }

    public function test_manager_may_not_grant_permissions_above_their_own_level(): void
    {
        $manager = User::factory()->create(['peran' => Role::Manager]);

        // The Manager's own capability is the ceiling for the module
        // permissions it may hand out: read + write on every operational module.
        foreach (Module::cases() as $module) {
            $this->assertTrue($manager->moduleCapability($module, 'read'));
            $this->assertTrue($manager->moduleCapability($module, 'write'));
        }

        // A Staff account may only ever carry the `staff` role: a Manager may
        // neither mint nor take over a Manager, the Owner, a Client or the Web
        // Manager — the ceiling holds whatever the payload contains.
        foreach ([Role::Manager, Role::Owner, Role::WebManager, Role::Client] as $role) {
            $target = User::factory()->create(['peran' => $role]);

            $this->assertAbility('manage-staff', false, $manager, $target);
        }

        // A genuine Staff account stays inside the ceiling.
        $staff = User::factory()->create(['peran' => Role::Staff]);

        $this->assertAbility('manage-staff', true, $manager, $staff);
    }

    public function test_owner_may_manage_managers_and_the_web_manager(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $manager = User::factory()->create(['peran' => Role::Manager]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->assertAbility('manage-managers', true, $owner, $manager);
        $this->assertAbility('manage-web-manager', true, $owner, $webManager);
        $this->assertAbility('approve', true, $owner);
    }

    public function test_owner_is_read_only_over_operational_modules(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        foreach (Module::cases() as $module) {
            $this->assertTrue($owner->moduleCapability($module, 'read'));
            $this->assertFalse($owner->moduleCapability($module, 'write'));
        }
    }

    public function test_client_and_guest_have_no_account_management_access(): void
    {
        // A guest holds no account-management ability.
        foreach (array_keys(self::ABILITY_POLICY_METHODS) as $ability) {
            $this->assertFalse(Gate::allows($ability));
        }

        $client = User::factory()->create(['peran' => Role::Client]);

        foreach (array_keys(self::ABILITY_POLICY_METHODS) as $ability) {
            $this->assertAbility($ability, false, $client);
        }
    }

    public function test_web_manager_may_not_approve(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $this->assertAbility('approve', false, $webManager);
    }

    public function test_web_manager_reads_every_module_and_writes_only_the_content_module(): void
    {
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        // Every operational module is readable to the Web Manager: the
        // platform reads the operational data for diagnosis.
        foreach (Module::cases() as $module) {
            $this->assertTrue($webManager->moduleCapability($module, 'read'));
        }

        // The content module is the Web Manager's own: the media library, the
        // site's content, the configuration and the SEO (ruling R2).
        $this->assertTrue($webManager->moduleCapability(Module::Content, 'write'));

        // The other three stay read-only: the operational data is not the
        // Web Manager's to change.
        foreach ([Module::Event, Module::Vendor, Module::Budgeting] as $module) {
            $this->assertFalse($webManager->moduleCapability($module, 'write'));
        }
    }

    public function test_client_has_no_access_to_operational_modules(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);

        foreach (Module::cases() as $module) {
            $this->assertFalse($client->moduleCapability($module, 'read'));
            $this->assertFalse($client->moduleCapability($module, 'write'));
        }
    }

    public function test_staff_module_access_follows_the_manager_set_toggles(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'sub_kelas_staff' => StaffSubclass::Keuangan,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
                Module::Vendor->value => ['read' => true, 'write' => false],
            ],
        ]);

        $this->assertTrue($staff->moduleCapability(Module::Event, 'read'));
        $this->assertTrue($staff->moduleCapability(Module::Event, 'write'));
        $this->assertTrue($staff->moduleCapability(Module::Vendor, 'read'));
        $this->assertFalse($staff->moduleCapability(Module::Vendor, 'write'));

        // Modules the Manager did not switch on grant nothing.
        $this->assertFalse($staff->moduleCapability(Module::Budgeting, 'read'));
        $this->assertFalse($staff->moduleCapability(Module::Budgeting, 'write'));
        $this->assertFalse($staff->moduleCapability(Module::Content, 'read'));
        $this->assertFalse($staff->moduleCapability(Module::Content, 'write'));

        // A Staff account holds no account-management ability.
        $this->assertAbility('manage-staff', false, $staff);
    }

    /**
     * Assert a gate ability and the policy method behind it agree.
     *
     * The gate names are class callbacks pointing at the policy methods, so
     * both must answer the same way (one implementation per rule).
     */
    private function assertAbility(string $ability, bool $allowed, User $actor, ?User $target = null): void
    {
        $this->actingAs($actor);

        $arguments = $target === null ? [] : [$target];

        $this->assertSame(
            $allowed,
            Gate::allows($ability, $arguments),
            "The [{$ability}] gate must be ".($allowed ? 'allowed' : 'denied')." for a {$actor->role()->value}.",
        );

        $method = self::ABILITY_POLICY_METHODS[$ability];

        $this->assertSame(
            $allowed,
            app(UserPolicy::class)->{$method}($actor, ...$arguments),
            "The [{$method}] policy method must be ".($allowed ? 'allowed' : 'denied')." for a {$actor->role()->value}.",
        );
    }
}
