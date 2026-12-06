<?php

namespace Tests\Feature\Vendor;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * The vendor's own account, created by the Manager from the vendor record.
 *
 * Vendors are records *and* accounts (owner decision 2026-11-09): the account
 * is created the way a Staff account is — an initial password the account must
 * replace at its first sign-in — and the role it carries reaches the vendor
 * portal and nothing else.
 */
class VendorAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_creates_the_vendor_account(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $response = $this->actingAs($this->manager())->post(route('vendor.akun.store', $vendor), [
            'email' => 'vendor@example.com',
            'telepon' => '081200000002',
            'password_awal' => 'rahasia-awal',
        ]);

        $response->assertRedirect(route('vendors.show', $vendor));

        $akun = User::query()->where('email', 'vendor@example.com')->sole();
        $this->assertSame(Role::Vendor, $akun->peran);
        $this->assertSame($vendor->id, $akun->vendor_id);
        $this->assertTrue($akun->harus_ganti_password, 'The account is not forced to replace its initial password.');
        $this->assertSame($vendor->nama_vendor, $akun->nama);
        $this->assertSame(AccountStatus::Aktif, $akun->accountStatus());

        // The creation is audited, in the same transaction as the account.
        $log = AuditLog::query()->where('action', 'buat')->where('entity', 'akun')->sole();
        $this->assertSame($akun->id, $log->entity_id);
        $this->assertSame($akun->id, $log->actor_id);
        $this->assertNull($log->before_value);
        $this->assertSame(Role::Vendor->value, $log->after_value['peran']);
        $this->assertSame($vendor->id, $log->after_value['vendor_id']);
        $this->assertTrue($log->after_value['harus_ganti_password']);
    }

    public function test_a_duplicate_email_is_refused(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        User::factory()->create(['email' => 'vendor@example.com']);

        $this->actingAs($this->manager())->post(route('vendor.akun.store', $vendor), [
            'email' => 'vendor@example.com',
            'telepon' => '081200000002',
            'password_awal' => 'rahasia-awal',
        ])->assertSessionHasErrors('email');

        $this->assertSame(0, User::query()->where('peran', Role::Vendor)->count());
        $this->assertSame(0, AuditLog::query()->where('entity', 'akun')->count());
    }

    public function test_a_staff_account_without_staff_administration_is_refused(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $staff = User::factory()->create(['peran' => Role::Staff]);

        $this->actingAs($staff)->post(route('vendor.akun.store', $vendor), [
            'email' => 'vendor@example.com',
            'telepon' => '081200000002',
            'password_awal' => 'rahasia-awal',
        ])->assertForbidden();

        $this->assertSame(0, User::query()->where('peran', Role::Vendor)->count());
    }

    public function test_the_vendor_signs_in_and_lands_on_the_portal(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
            'email' => 'vendor@example.com',
            'password' => 'rahasia-awal',
            'status' => AccountStatus::Aktif,
        ]);

        $this->post(route('login'), [
            'email' => 'vendor@example.com',
            'password' => 'rahasia-awal',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_revoking_the_account_deactivates_it(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $this->actingAs($this->manager())->post(route('vendor.akun.store', $vendor), [
            'email' => 'vendor@example.com',
            'telepon' => '081200000002',
            'password_awal' => 'rahasia-awal',
        ])->assertRedirect();

        $this->actingAs($this->manager())
            ->post(route('vendor.akun.revoke', $vendor))
            ->assertRedirect(route('vendors.show', $vendor));

        $akun = User::query()->where('email', 'vendor@example.com')->sole();
        $this->assertSame(AccountStatus::Nonaktif, $akun->accountStatus());

        $log = AuditLog::query()->where('action', 'revoke')->sole();
        $this->assertSame($akun->id, $log->entity_id);
    }

    public function test_a_vendor_is_refused_on_every_internal_dashboard_and_module(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $akun = User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
        ]);

        foreach (['/dashboard', '/client', '/owner', '/admin', '/events', '/budgets'] as $path) {
            $this->actingAs($akun)->get($path)->assertForbidden();
        }
    }

    public function test_a_vendor_passes_neither_the_module_gate_nor_the_staff_gate(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $akun = User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
        ]);

        // The module gate: no operational module, read or write.
        foreach (Module::cases() as $module) {
            $this->assertFalse(Gate::forUser($akun)->allows('read-module', $module), "A vendor holds read on {$module->value}.");
            $this->assertFalse(Gate::forUser($akun)->allows('write-module', $module), "A vendor holds write on {$module->value}.");
        }

        // The staff-administration gate: not for a vendor account, nor over one.
        $this->assertFalse(Gate::forUser($akun)->allows('manage-staff'));
        $this->assertFalse(Gate::forUser($akun)->allows('manage-staff', $akun));
    }

    public function test_the_header_labels_the_account_as_a_vendor(): void
    {
        $vendor = $this->vendor('CV Anggun Dekorasi');

        $akun = User::factory()->create([
            'peran' => Role::Vendor,
            'vendor_id' => $vendor->id,
        ]);

        $this->actingAs($akun)
            ->get('/')
            ->assertOk()
            ->assertSee(route('vendor.dashboard'), false);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function vendor(string $name): Vendor
    {
        return Vendor::factory()->create(['nama_vendor' => $name]);
    }
}
