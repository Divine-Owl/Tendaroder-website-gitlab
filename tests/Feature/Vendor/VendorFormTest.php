<?php

namespace Tests\Feature\Vendor;

use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The vendor write path — the add/edit form, the status change and the audit
 * row every mutation writes (concept/06-vendor-management.md:24-38,
 * concept/pages/vendor-management.md:14-20, :30).
 *
 * The form only offers the two legal status values; the server refuses
 * anything else, so a crafted payload never moves a vendor illegally. Every
 * mutation and its audit row commit together, and a read-only account gets 403
 * on the screens and on the POST routes alike: a hidden control is never the
 * authority.
 */
class VendorFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The suite defaults to the `array` session driver. The bilingual
        // error assertions read the flashed failure keys back on a later
        // request, so the tests run the driver `.env` uses as well.
        config(['session.driver' => 'database']);
    }

    public function test_a_manager_can_create_a_vendor(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        // The house redirects silently: no flash message, no confirmation
        // screen — the updated register is the confirmation.
        $response->assertRedirect(route('vendors.index'));
        $response->assertSessionHasNoErrors();

        $vendor = Vendor::query()->sole();

        $this->assertSame('CV Anggun Dekorasi', $vendor->nama_vendor);
        $this->assertSame('Dekorasi', $vendor->jenis_vendor);
        $this->assertSame('Jl. Merdeka 1', $vendor->alamat);
        $this->assertSame('081200000001', $vendor->kontak);
        $this->assertSame(VendorStatus::Aktif, $vendor->status_vendor);

        // One creation row, on the closed vocabulary's `vendor` entity.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($vendor->id, $log->entity_id);
        $this->assertNull($log->before_value, 'A creation row carries no before state.');
        $this->assertSame([
            'id_vendor' => $vendor->id,
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => 'Aktif',
        ], $log->after_value);
    }

    public function test_a_staff_member_with_vendor_write_access_can_create_a_vendor(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Vendor->value => ['read' => true, 'write' => true],
            ],
        ]);

        $response = $this->actingAs($staff)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('vendors.index'));

        $vendor = Vendor::query()->sole();

        $log = AuditLog::query()->sole();

        $this->assertSame($staff->id, $log->actor_id);
        $this->assertSame(Role::Staff, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($vendor->id, $log->entity_id);
    }

    public function test_the_vendor_name_is_required(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => '',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('vendors.create'));
        $response->assertSessionHasErrors(['nama_vendor' => 'Nama vendor wajib diisi']);

        // A refused submission writes neither the vendor nor an audit row.
        $this->assertDatabaseCount('vendors', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The refusal is shown inline, in both languages.
        $this->withSessionCookie()
            ->get(route('vendors.create'))
            ->assertOk()
            ->assertSeeInOrder(['Nama vendor wajib diisi', 'The vendor name is required']);
    }

    public function test_the_service_type_is_required(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => '',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('vendors.create'));
        $response->assertSessionHasErrors(['jenis_vendor' => 'Jenis layanan wajib diisi']);

        $this->assertDatabaseCount('vendors', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->withSessionCookie()
            ->get(route('vendors.create'))
            ->assertOk()
            ->assertSeeInOrder(['Jenis layanan wajib diisi', 'The service type is required']);
    }

    public function test_the_status_must_be_a_known_value(): void
    {
        $manager = $this->manager();

        // `Menunggu Persetujuan` is a relation's status, not a vendor status.
        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => 'Menunggu Persetujuan',
        ]);

        $response->assertRedirect(route('vendors.create'));
        $response->assertSessionHasErrors(['status_vendor' => 'Status tidak valid']);

        $this->assertDatabaseCount('vendors', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // `status_vendor.enum` is the key Rule::enum() reports — the test
        // proves the key shape is correct and the English companion is found.
        $this->withSessionCookie()
            ->get(route('vendors.create'))
            ->assertOk()
            ->assertSeeInOrder(['Status tidak valid', 'The status is not valid']);
    }

    public function test_the_address_and_the_contact_are_optional(): void
    {
        $manager = $this->manager();

        $response = $this->actingAs($manager)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif->value,
        ]);

        $response->assertRedirect(route('vendors.index'));

        $vendor = Vendor::query()->sole();

        $this->assertNull($vendor->alamat, 'A vendor without an address carries one.');
        $this->assertNull($vendor->kontak, 'A vendor without a contact carries one.');

        $log = AuditLog::query()->sole();

        $this->assertArrayHasKey('alamat', $log->after_value);
        $this->assertArrayHasKey('kontak', $log->after_value);
        $this->assertNull($log->after_value['alamat']);
        $this->assertNull($log->after_value['kontak']);
    }

    public function test_a_manager_can_edit_a_vendor(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $response = $this->actingAs($manager)->post(route('vendors.update', $vendor), [
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'alamat' => 'Jl. Sudirman 2',
            'kontak' => '081200000002',
            'status_vendor' => VendorStatus::Nonaktif->value,
        ]);

        $response->assertRedirect(route('vendors.index'));

        $vendor->refresh();

        $this->assertSame('CV Jaya Sound', $vendor->nama_vendor);
        $this->assertSame('Sound System', $vendor->jenis_vendor);
        $this->assertSame('Jl. Sudirman 2', $vendor->alamat);
        $this->assertSame('081200000002', $vendor->kontak);
        $this->assertSame(VendorStatus::Nonaktif, $vendor->status_vendor);

        // One ubah row, carrying the before and after payloads.
        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($vendor->id, $log->entity_id);
        $this->assertSame([
            'id_vendor' => $vendor->id,
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => 'Aktif',
        ], $log->before_value);
        $this->assertSame([
            'id_vendor' => $vendor->id,
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'alamat' => 'Jl. Sudirman 2',
            'kontak' => '081200000002',
            'status_vendor' => 'Nonaktif',
        ], $log->after_value);
    }

    public function test_the_status_change_is_an_ubah_row(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $this->actingAs($manager)->post(route('vendors.update', $vendor), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => $vendor->alamat,
            'kontak' => $vendor->kontak,
            'status_vendor' => VendorStatus::Nonaktif->value,
        ])->assertRedirect(route('vendors.index'));

        $log = AuditLog::query()->sole();

        $this->assertSame('ubah', $log->action);
        $this->assertSame('Aktif', $log->before_value['status_vendor']);
        $this->assertSame('Nonaktif', $log->after_value['status_vendor']);
    }

    public function test_the_edit_form_shows_the_current_values(): void
    {
        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Nonaktif,
        ]);

        $response = $this->actingAs($this->manager())->get(route('vendors.edit', $vendor));

        $response->assertOk();

        $html = $this->html($response->getContent());

        $this->assertStringContainsString('value="CV Anggun Dekorasi"', $html, 'The edit form lost the vendor name.');
        $this->assertStringContainsString('value="Dekorasi"', $html, 'The edit form lost the service type.');
        $this->assertStringContainsString('Jl. Merdeka 1', $html, 'The edit form lost the address.');
        $this->assertStringContainsString('value="081200000001"', $html, 'The edit form lost the contact.');
        $this->assertStringContainsString('value="Nonaktif" selected', $html, 'The edit form does not mark the current status.');
    }

    public function test_a_read_only_role_cannot_reach_the_write_routes(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $vendor = Vendor::factory()->create();

        // The Owner reviews and tracks: the screens and the POSTs both refuse
        // it server-side. A hidden control is never the authority.
        $this->actingAs($owner)->get(route('vendors.create'))->assertForbidden();
        $this->actingAs($owner)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif->value,
        ])->assertForbidden();

        $this->actingAs($owner)->get(route('vendors.edit', $vendor))->assertForbidden();
        $this->actingAs($owner)->post(route('vendors.update', $vendor), [
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'status_vendor' => VendorStatus::Aktif->value,
        ])->assertForbidden();

        // Nothing changed.
        $this->assertDatabaseCount('vendors', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_staff_member_without_vendor_write_access_is_refused(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Vendor->value => ['read' => true, 'write' => false],
            ],
        ]);

        $vendor = Vendor::factory()->create();

        $this->actingAs($staff)->get(route('vendors.create'))->assertForbidden();
        $this->actingAs($staff)->post(route('vendors.store'), [
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif->value,
        ])->assertForbidden();

        $this->actingAs($staff)->get(route('vendors.edit', $vendor))->assertForbidden();
        $this->actingAs($staff)->post(route('vendors.update', $vendor), [
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'status_vendor' => VendorStatus::Aktif->value,
        ])->assertForbidden();

        $this->assertDatabaseCount('vendors', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_crafted_vendor_id_is_not_found(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create();

        $missing = $vendor->id + 1000;

        $this->actingAs($manager)->get(route('vendors.edit', $missing))->assertNotFound();
        $this->actingAs($manager)->post(route('vendors.update', $missing), [
            'nama_vendor' => 'CV Jaya Sound',
            'jenis_vendor' => 'Sound System',
            'status_vendor' => VendorStatus::Aktif->value,
        ])->assertNotFound();

        // The real vendor is untouched, and nothing was audited.
        $this->assertNotNull(Vendor::query()->find($vendor->id));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_vendor_change_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the vendor row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('vendors.update', $vendor), [
                'nama_vendor' => 'CV Jaya Sound',
                'jenis_vendor' => 'Sound System',
                'alamat' => $vendor->alamat,
                'kontak' => $vendor->kontak,
                'status_vendor' => VendorStatus::Nonaktif->value,
            ]);

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The vendor change was rolled back: the row and the audit log are as
        // they were before the attempt.
        $vendor->refresh();

        $this->assertSame('CV Anggun Dekorasi', $vendor->nama_vendor);
        $this->assertSame('Dekorasi', $vendor->jenis_vendor);
        $this->assertSame(VendorStatus::Aktif, $vendor->status_vendor);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_register_offers_the_write_actions_only_with_write_access(): void
    {
        $manager = $this->manager();
        $owner = User::factory()->create(['peran' => Role::Owner]);

        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);

        // Manager: all three actions.
        $managerList = $this->actingAs($manager)->get(route('vendors.index'));

        $managerList->assertOk();

        $managerHtml = $this->html($managerList->getContent());
        $managerRow = $this->rowFor($managerHtml, 'CV Anggun Dekorasi');

        $this->assertTrue(str_contains($managerRow, 'Lihat'), 'The Manager\'s row offers no view action.');
        $this->assertTrue(str_contains($managerRow, 'Edit'), 'The Manager\'s row offers no edit action.');
        $this->assertTrue(str_contains($managerRow, 'Hapus'), 'The Manager\'s row offers no delete action.');

        // Owner: view only.
        $ownerList = $this->actingAs($owner)->get(route('vendors.index'));

        $ownerList->assertOk();

        $ownerHtml = $this->html($ownerList->getContent());
        $ownerRow = $this->rowFor($ownerHtml, 'CV Anggun Dekorasi');

        $this->assertTrue(str_contains($ownerRow, 'Lihat'), 'The Owner\'s row offers no view action.');
        $this->assertFalse(str_contains($ownerRow, 'Edit'), 'The Owner\'s row offers the edit action.');
        $this->assertFalse(str_contains($ownerRow, 'Hapus'), 'The Owner\'s row offers the delete action.');

        // No Tambah Vendor for the Owner.
        $this->assertFalse(str_contains($ownerHtml, 'Tambah Vendor'), 'The Owner sees the Tambah Vendor button.');

        // No CTA in the empty state for the Owner.
        $vendor->delete();

        $ownerEmpty = $this->actingAs($owner)->get(route('vendors.index'));

        $ownerEmpty->assertOk();

        $ownerEmptyHtml = $this->html($ownerEmpty->getContent());
        $this->assertFalse(str_contains($ownerEmptyHtml, 'Tambah Vendor'), 'The Owner\'s empty state offers the CTA.');
    }

    public function test_the_register_offers_the_add_action_with_write_access(): void
    {
        $manager = $this->manager();
        $owner = User::factory()->create(['peran' => Role::Owner]);

        // Header button: Manager sees it.
        $managerList = $this->actingAs($manager)->get(route('vendors.index'));

        $managerList->assertOk();

        $managerHtml = $this->html($managerList->getContent());

        $this->assertTrue(
            str_contains($managerHtml, 'href="'.route('vendors.create').'"'),
            'The Manager\'s header offers no create action.',
        );

        // Header button: Owner does not.
        $ownerList = $this->actingAs($owner)->get(route('vendors.index'));

        $ownerList->assertOk();

        $ownerHtml = $this->html($ownerList->getContent());

        $this->assertFalse(
            str_contains($ownerHtml, 'href="'.route('vendors.create').'"'),
            'The Owner\'s header offers a create action.',
        );

        // Empty state CTA: Manager sees it.
        Vendor::factory()->create()->delete(); // ensure empty register

        $managerEmpty = $this->actingAs($manager)->get(route('vendors.index'));

        $managerEmpty->assertOk();

        $managerEmptyHtml = $this->html($managerEmpty->getContent());

        $this->assertTrue(
            str_contains($managerEmptyHtml, 'href="'.route('vendors.create').'"'),
            'The Manager\'s empty state offers no CTA.',
        );

        // Empty state CTA: Owner does not.
        $ownerEmpty = $this->actingAs($owner)->get(route('vendors.index'));

        $ownerEmpty->assertOk();

        $ownerEmptyHtml = $this->html($ownerEmpty->getContent());

        $this->assertFalse(
            str_contains($ownerEmptyHtml, 'href="'.route('vendors.create').'"'),
            'The Owner\'s empty state offers a CTA.',
        );
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the form's own behaviour.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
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
     * The rendered table row of one vendor, or an empty string when no row
     * carries the vendor's name.
     */
    private function rowFor(string $content, string $vendorName): string
    {
        foreach (explode('<tr', $content) as $row) {
            if (str_contains($row, $vendorName)) {
                return $row;
            }
        }

        return '';
    }

    /**
     * Send the current session cookie, as a browser does on every request.
     *
     * The test client never resends response cookies, so each request would
     * otherwise start a fresh session id and never read the previous
     * request's flashed failures back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
