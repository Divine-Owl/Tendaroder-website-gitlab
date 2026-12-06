<?php

namespace Tests\Feature\Vendor;

use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The vendor delete — the soft delete, the audit row and the relation
 * survival rule (concept/06-vendor-management.md:74, concept/09-data-model.md).
 *
 * The delete is a plain POST: the specification asks for a confirmation on
 * the event delete and on nothing else. The model soft-deletes, so the row
 * and the audit trail keep their referent. The relations are not touched:
 * a deleted vendor stays present in old records, and the relation resolves
 * through withTrashed(). A read-only account gets 403 on the POST.
 */
class VendorDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_delete_soft_deletes_the_vendor(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);

        $response = $this->actingAs($manager)->post(route('vendors.destroy', $vendor));

        $response->assertRedirect(route('vendors.index'));

        // Gone from the register and from the default query...
        $this->assertNull(Vendor::query()->find($vendor->id), 'The deleted vendor is still visible.');

        $list = $this->actingAs($manager)->get(route('vendors.index'));

        $list->assertOk();

        $this->assertFalse(
            str_contains($this->html($list->getContent()), 'CV Anggun Dekorasi'),
            'The deleted vendor is still rendered in the list.',
        );

        // ...but the row survives, which is what a soft delete means.
        $trashed = Vendor::withTrashed()->find($vendor->id);

        $this->assertNotNull($trashed, 'The vendor row was destroyed instead of soft-deleted.');
        $this->assertNotNull($trashed->deleted_at, 'The vendor row carries no deletion time.');
    }

    public function test_the_delete_writes_a_hapus_audit_row(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'alamat' => 'Jl. Merdeka 1',
            'kontak' => '081200000001',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $this->actingAs($manager)->post(route('vendors.destroy', $vendor))->assertRedirect(route('vendors.index'));

        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('hapus', $log->action);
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
        $this->assertNull($log->after_value, 'A deletion row carries an after state.');
    }

    public function test_a_deleted_vendor_still_names_itself_in_its_relations(): void
    {
        $manager = $this->manager();
        $client = User::factory()->create(['peran' => Role::Client, 'nama' => 'Budi Santoso']);

        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'client_id' => $client->id,
        ]);

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
        ]);

        // Create the relation over the vendor.
        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'status_vendor' => EventVendorStatus::Disetujui,
        ]);

        // Delete the vendor.
        $this->actingAs($manager)->post(route('vendors.destroy', $vendor))->assertRedirect(route('vendors.index'));

        // The relation still resolves its vendor.
        $relation->refresh();

        $this->assertNotNull($relation->vendor, 'The deleted vendor is null in its relation.');
        $this->assertSame('CV Anggun Dekorasi', $relation->vendor->nama_vendor, 'The deleted vendor lost its name in its relation.');
    }

    public function test_a_read_only_role_cannot_delete(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $webManager = User::factory()->create(['peran' => Role::WebManager]);

        $vendor = Vendor::factory()->create();

        // The Owner reviews and tracks: the POST refuses it server-side. A
        // hidden control is never the authority.
        $this->actingAs($owner)->post(route('vendors.destroy', $vendor))->assertForbidden();
        $this->actingAs($webManager)->post(route('vendors.destroy', $vendor))->assertForbidden();

        // Nothing changed.
        $this->assertNotNull(Vendor::query()->find($vendor->id), 'A forged request deleted the vendor.');
        $this->assertNull($vendor->fresh()->deleted_at, 'A forged request soft-deleted the vendor.');
        $this->assertDatabaseCount('audit_logs', 0);

        $list = $this->actingAs($owner)->get(route('vendors.index'));

        $list->assertOk();

        $this->assertTrue(
            str_contains($this->html($list->getContent()), $vendor->nama_vendor),
            'The vendor disappeared from the read-only account\'s list.',
        );
    }

    public function test_the_delete_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();

        $vendor = Vendor::factory()->create([
            'nama_vendor' => 'CV Anggun Dekorasi',
            'jenis_vendor' => 'Dekorasi',
            'status_vendor' => VendorStatus::Aktif,
        ]);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the vendor has been written, so the
        // transaction has something to undo.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('vendors.destroy', $vendor));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // No change survives: the vendor and the log are as they were.
        $this->assertNotNull(Vendor::query()->find($vendor->id), 'The rolled-back delete removed the vendor.');
        $this->assertNull($vendor->fresh()->deleted_at, 'The rolled-back delete soft-deleted the vendor.');
        $this->assertDatabaseCount('audit_logs', 0);

        $list = $this->actingAs($manager)->get(route('vendors.index'));

        $list->assertOk();

        $this->assertTrue(
            str_contains($this->html($list->getContent()), 'CV Anggun Dekorasi'),
            'The rolled-back delete removed the vendor from the list.',
        );
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the delete.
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
}
