<?php

namespace Tests\Feature\Event;

use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The event-vendor relation — report.md:1983/row 6.
 *
 * The relation is created from the event detail screen's Vendor tab. The
 * payload carries only `vendor_id` and the event's `kebutuhan_event_id`, and
 * the relation row — `event_vendors` — is stored pending the Owner's
 * approval in `Menunggu Persetujuan`. The row and its audit row commit
 * together: `buat` on the `vendor` entity, keyed by the relation's id.
 *
 * The relation is told by `kebutuhan_event_id`, the column of
 * `event_vendors` (the payload that names the event's live need), never by an
 * unknown `kebutuhan_id`.
 */
class EventVendorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_vendor_can_be_linked_to_an_event(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = Vendor::factory()->create();
        $need = $this->need($event);

        $response = $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $response->assertRedirect($this->vendorTabUrl($event));

        $relation = EventVendor::query()->sole();

        $this->assertSame($event->id, $relation->event_id);
        $this->assertSame($vendor->id, $relation->vendor_id);
        $this->assertSame($need->id, $relation->kebutuhan_event_id);
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);

        // One creation row, on the closed vocabulary's `vendor` entity and
        // keyed by the relation's id.
        $log = AuditLog::query()->sole();

        $this->assertSame('buat', $log->action);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertNull($log->before_value, 'A creation row carries no before state.');
        $this->assertSame([
            'id_event_vendor' => $relation->id,
            'id_event' => $event->id,
            'id_vendor' => $vendor->id,
            'id_kebutuhan' => $need->id,
            'status_vendor' => 'Menunggu Persetujuan',
        ], $log->after_value);
    }

    public function test_a_crafted_relation_id_is_not_stored(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = Vendor::factory()->create();
        $need = $this->need($event);

        $missing = $need->id + 1000;

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $missing,
        ])->assertSessionHasErrors('kebutuhan_event_id');

        $this->assertDatabaseCount('event_vendors', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_staff_member_without_vendor_write_access_gets_a_403(): void
    {
        $staff = User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => [
                Module::Event->value => ['read' => true, 'write' => true],
            ],
        ]);

        $event = $this->event();

        $this->actingAs($staff)->post(route('events.vendor.store', $event))->assertForbidden();
    }

    public function test_the_owner_reaches_the_link_form_only_to_see_the_tab(): void
    {
        $owner = $this->owner();
        $event = $this->event();

        $this->actingAs($owner)
            ->get(route('events.vendor.create', $event))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']))
            ->assertOk();
    }

    /**
     * The detail screen's Vendor tab, as an address.
     */
    private function vendorTabUrl(Event $event): string
    {
        return route('events.show', ['event' => $event->id, 'tab' => 'vendor']);
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    private function event(): Event
    {
        return Event::factory()->create(['nama_event' => 'Seminar Teknologi']);
    }

    private function need(Event $event): KebutuhanEvent
    {
        return KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
        ]);
    }
}
