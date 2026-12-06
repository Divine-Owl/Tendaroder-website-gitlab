<?php

namespace Tests\Feature\Vendor;

use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\VendorStatus;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

class EventVendorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_link_a_vendor_to_a_need(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $response = $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));

        $relation = EventVendor::query()->sole();
        $this->assertSame($event->id, $relation->event_id);
        $this->assertSame($vendor->id, $relation->vendor_id);
        $this->assertSame($need->id, $relation->kebutuhan_event_id);
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);

        $log = AuditLog::query()->where('action', 'buat')->sole();
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertNull($log->before_value);
        $this->assertSame([
            'id_event_vendor' => $relation->id,
            'id_event' => $event->id,
            'id_vendor' => $vendor->id,
            'id_kebutuhan' => $need->id,
            'status_vendor' => 'Menunggu Persetujuan',
        ], $log->after_value);
    }

    public function test_the_link_is_created_pending_even_when_the_payload_carries_a_status(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'status_vendor' => 'Disetujui',
        ]);

        $relation = EventVendor::query()->sole();
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);
        $this->assertSame(1, AuditLog::query()->where('action', 'buat')->count());
    }

    public function test_a_staff_member_with_vendor_write_access_can_link_a_vendor(): void
    {
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $staff = $this->staff([Module::Vendor->value => ['read' => true, 'write' => true]]);

        $this->actingAs($staff)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertRedirect();

        $this->assertSame(1, EventVendor::query()->count());
        $log = AuditLog::query()->where('action', 'buat')->sole();
        $this->assertSame(Role::Staff, $log->actor_role);
    }

    public function test_the_vendor_select_offers_active_vendors_only(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $this->need($event, 'Tenda', 10, 500000);
        $aktif = $this->vendor('CV Aktif', VendorStatus::Aktif);
        $nonaktif = $this->vendor('CV Nonaktif', VendorStatus::Nonaktif);
        $deleted = $this->vendor('CV Dihapus', VendorStatus::Aktif);
        $deleted->delete();

        $screen = $this->actingAs($manager)->get(route('events.vendor.create', $event));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('CV Aktif', $html);
        $this->assertStringNotContainsString('CV Nonaktif', $html);
        $this->assertStringNotContainsString('CV Dihapus', $html);
    }

    public function test_the_need_select_lists_only_this_event_s_live_needs(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $this->need($event, 'Tenda', 10, 500000);
        $otherEvent = Event::factory()->create();
        $otherNeed = KebutuhanEvent::factory()->create(['event_id' => $otherEvent->id]);
        $trashedNeed = $this->need($event, 'Panggung', 1, 3000000);
        $trashedNeed->delete();

        $screen = $this->actingAs($manager)->get(route('events.vendor.create', $event));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Tenda', $html);
        $this->assertStringNotContainsString('Panggung', $html);
        $this->assertStringNotContainsString($otherNeed->nama_kebutuhan, $html);
    }

    public function test_an_inactive_vendor_is_refused_on_creation(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Nonaktif', VendorStatus::Nonaktif);
        $need = $this->need($event, 'Tenda', 10, 500000);

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertSessionHasErrors('vendor_id');

        $this->assertStringContainsString(
            'Vendor harus vendor aktif yang belum dihapus',
            session('errors')->get('vendor_id')[0],
        );

        $this->assertSame(0, EventVendor::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_another_event_s_need_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $otherEvent = Event::factory()->create();
        $otherNeed = KebutuhanEvent::factory()->create(['event_id' => $otherEvent->id]);

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $otherNeed->id,
        ])->assertSessionHasErrors('kebutuhan_event_id');

        $this->assertSame(0, EventVendor::query()->count());
    }

    public function test_a_duplicate_live_relation_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        // The first link goes through the route, so the log carries the row
        // the second POST must not create.
        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertRedirect();

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertSessionHasErrors([
            'kebutuhan_event_id' => 'Vendor ini sudah terhubung ke kebutuhan itu',
        ]);

        // The English companion is resolved from the stable rule key, so the
        // duplicate's message carries it too: a key that drifted would drop
        // the line silently. The redirect is followed so the flashed errors
        // render on the returned form in both languages.
        $this->actingAs($manager)
            ->followingRedirects()
            ->post(route('events.vendor.store', $event), [
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
            ])
            ->assertOk()
            ->assertSeeInOrder([
                'Vendor ini sudah terhubung ke kebutuhan itu',
                'This vendor is already linked to that need',
            ]);

        $this->assertSame(1, EventVendor::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'buat')->count());
    }

    public function test_a_deactivated_relation_does_not_block_a_re_link(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);
        $relation->delete();

        $this->actingAs($manager)->post(route('events.vendor.store', $event), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertRedirect();

        $this->assertSame(2, EventVendor::withTrashed()->count());
        $this->assertSame(1, EventVendor::query()->count());
    }

    public function test_a_manager_can_edit_a_relation(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $vendor2 = $this->vendor('CV Sekar Jaya');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $need2 = $this->need($event, 'Panggung', 1, 3000000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->actingAs($manager)->post(route('events.vendor.update', [$event, $relation]), [
            'vendor_id' => $vendor2->id,
            'kebutuhan_event_id' => $need2->id,
        ])->assertRedirect();

        $relation->refresh();
        $this->assertSame($vendor2->id, $relation->vendor_id);
        $this->assertSame($need2->id, $relation->kebutuhan_event_id);

        $log = AuditLog::query()->where('action', 'ubah')->sole();
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertArrayHasKey('before_value', $log);
        $this->assertArrayHasKey('after_value', $log);
    }

    public function test_editing_an_approved_relation_reopens_it(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'status_vendor' => EventVendorStatus::Disetujui,
        ]);

        $this->actingAs($manager)->post(route('events.vendor.update', [$event, $relation]), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertRedirect();

        $relation->refresh();
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);
        $this->assertSame(1, AuditLog::query()->where('action', 'ubah')->count());
    }

    public function test_an_edit_keeps_a_vendor_that_has_gone_inactive(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi', VendorStatus::Nonaktif);
        $need = $this->need($event, 'Tenda', 10, 500000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->actingAs($manager)->post(route('events.vendor.update', [$event, $relation]), [
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ])->assertRedirect();

        $relation->refresh();
        $this->assertSame($vendor->id, $relation->vendor_id);
    }

    public function test_a_relation_can_be_deactivated(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->actingAs($manager)->post(route('events.vendor.destroy', [$event, $relation]))->assertRedirect();

        $this->assertNull(EventVendor::query()->find($relation->id));
        $trashed = EventVendor::withTrashed()->find($relation->id);
        $this->assertNotNull($trashed->deleted_at);

        $log = AuditLog::query()->where('action', 'hapus')->sole();
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertNull($log->after_value);

        $screen = $this->actingAs($manager)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $this->assertStringNotContainsString($vendor->nama_vendor, $this->html($screen->getContent()));
    }

    public function test_the_tab_lists_the_relations(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $screen = $this->actingAs($manager)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString($vendor->nama_vendor, $html);
        $this->assertStringContainsString($vendor->jenis_vendor, $html);
        $this->assertStringContainsString($need->nama_kebutuhan, $html);
        $this->assertStringContainsString('Menunggu Persetujuan', $html);
        $this->assertSame(1, preg_match_all('/<table/', $html));
    }

    public function test_the_tab_says_when_nothing_is_linked(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $this->need($event, 'Tenda', 10, 500000);

        $screen = $this->actingAs($manager)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Belum ada vendor yang terhubung.', $html);
        $this->assertStringNotContainsString('<table', $html);
        $this->assertStringContainsString('Hubungkan Vendor', $html);
    }

    public function test_the_tab_explains_that_a_need_is_required(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $screen = $this->actingAs($manager)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Hubungkan vendor tidak tersedia karena event ini belum memiliki kebutuhan.', $html);
        $this->assertStringNotContainsString('Hubungkan Vendor', $html);
    }

    public function test_the_tab_lists_only_this_event_s_relations(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $event2 = Event::factory()->create();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event2, 'Tenda', 10, 500000);

        $relation = EventVendor::factory()->create([
            'event_id' => $event2->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $screen = $this->actingAs($manager)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringNotContainsString($vendor->nama_vendor, $html);
    }

    public function test_a_read_only_role_sees_no_controls(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $screen = $this->actingAs($owner)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());
        $this->assertStringNotContainsString('Hubungkan Vendor', $html);
        $this->assertStringNotContainsString('Ubah', $html);
        $this->assertStringNotContainsString('Hapus', $html);

        $this->actingAs($owner)->get(route('events.vendor.create', $event))->assertForbidden();
        $this->actingAs($owner)->post(route('events.vendor.store', $event))->assertForbidden();
        $this->actingAs($owner)->get(route('events.vendor.edit', [$event, $relation]))->assertForbidden();
        $this->actingAs($owner)->post(route('events.vendor.update', [$event, $relation]))->assertForbidden();
        $this->actingAs($owner)->post(route('events.vendor.destroy', [$event, $relation]))->assertForbidden();
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_a_staff_member_without_vendor_read_gets_a_notice_not_a_403(): void
    {
        $staff = $this->staff([Module::Event->value => ['read' => true, 'write' => true]]);
        $event = $this->event();

        $screen = $this->actingAs($staff)->get(route('events.show', ['event' => $event->id, 'tab' => 'vendor']));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Tab ini memuat data vendor.', $html);
    }

    public function test_a_relation_of_another_event_is_not_found(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $event2 = Event::factory()->create();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event2, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create([
            'event_id' => $event2->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->actingAs($manager)->get(route('events.vendor.edit', [$event, $relation]))->assertNotFound();
        $this->actingAs($manager)->post(route('events.vendor.update', [$event, $relation]))->assertNotFound();
        $this->actingAs($manager)->post(route('events.vendor.destroy', [$event, $relation]))->assertNotFound();
        $this->assertSame(1, EventVendor::query()->count());
    }

    public function test_a_crafted_relation_id_is_not_found(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $missing = $event->id + 1000;

        $this->actingAs($manager)->get(route('events.vendor.edit', [$event, $missing]))->assertNotFound();
        $this->actingAs($manager)->post(route('events.vendor.update', [$event, $missing]))->assertNotFound();
        $this->actingAs($manager)->post(route('events.vendor.destroy', [$event, $missing]))->assertNotFound();
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_relation_change_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();
            $this->actingAs($manager)->post(route('events.vendor.store', $event), [
                'vendor_id' => $vendor->id,
                'kebutuhan_event_id' => $need->id,
            ]);
            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        $this->assertSame(0, EventVendor::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_event_delete_deactivates_the_relations(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect();

        $this->assertNull(EventVendor::query()->find($relation->id));
        $trashed = EventVendor::withTrashed()->find($relation->id);
        $this->assertNotNull($trashed->deleted_at);

        $logs = AuditLog::query()->where('action', 'hapus')->get();
        $this->assertSame(3, $logs->count());

        $relLog = $logs->filter(fn ($l) => $l->before_value['id_event_vendor'] ?? null !== null)->first();
        $this->assertNotNull($relLog);
        $this->assertSame('vendor', $relLog->entity);
        $this->assertSame($relation->id, $relLog->entity_id);
        $this->assertNull($relLog->after_value);
    }

    public function test_the_delete_confirmation_screen_states_the_relation_count(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $this->need($event, 'Tenda', 10, 500000);
        $relation1 = EventVendor::factory()->create(['event_id' => $event->id, 'vendor_id' => $vendor->id]);
        $relation2 = EventVendor::factory()->create(['event_id' => $event->id, 'vendor_id' => $vendor->id]);

        $screen = $this->actingAs($manager)->get(route('events.delete', $event));
        $screen->assertOk();
        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('2 relasi vendor terkait juga akan dinonaktifkan.', $html);
    }

    public function test_the_need_delete_deactivates_the_relations_that_point_at_it(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $need2 = $this->need($event, 'Panggung', 1, 3000000);
        $rel1 = EventVendor::factory()->create(['event_id' => $event->id, 'kebutuhan_event_id' => $need->id, 'vendor_id' => $vendor->id]);
        $rel2 = EventVendor::factory()->create(['event_id' => $event->id, 'kebutuhan_event_id' => $need->id, 'vendor_id' => $vendor->id]);
        $rel3 = EventVendor::factory()->create(['event_id' => $event->id, 'kebutuhan_event_id' => $need2->id, 'vendor_id' => $vendor->id]);

        $this->actingAs($manager)->post(route('events.kebutuhan.destroy', [$event, $need]))->assertRedirect();

        $this->assertNull(EventVendor::query()->find($rel1->id));
        $this->assertNull(EventVendor::query()->find($rel2->id));
        $this->assertNotNull(EventVendor::query()->find($rel3->id));

        $logs = AuditLog::query()->where('action', 'hapus')->get();
        $relLogs = $logs->filter(fn ($l) => ($l->before_value['id_event_vendor'] ?? null) !== null);
        $this->assertSame(2, $relLogs->count());

        $needLog = $logs->filter(fn ($l) => ($l->before_value['id_kebutuhan'] ?? null) !== null)->first();
        $this->assertNotNull($needLog);
    }

    public function test_a_staff_member_without_vendor_write_can_still_delete_a_need(): void
    {
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create(['event_id' => $event->id, 'vendor_id' => $vendor->id, 'kebutuhan_event_id' => $need->id]);

        $staff = $this->staff([Module::Event->value => ['read' => true, 'write' => true]]);

        $this->actingAs($staff)->post(route('events.kebutuhan.destroy', [$event, $need]))->assertRedirect();

        $this->assertNull(EventVendor::query()->find($relation->id));
    }

    public function test_every_link_on_the_vendor_screens_resolves(): void
    {
        $manager = $this->manager();
        $event = $this->event();
        $vendor = $this->vendor('CV Anggun Dekorasi');
        $need = $this->need($event, 'Tenda', 10, 500000);
        $relation = EventVendor::factory()->create(['event_id' => $event->id, 'vendor_id' => $vendor->id, 'kebutuhan_event_id' => $need->id]);

        $screens = [
            route('events.index'),
            route('events.show', $event),
            route('events.show', ['event' => $event->id, 'tab' => 'vendor']),
            route('events.delete', $event),
            route('events.vendor.create', $event),
            route('events.vendor.edit', [$event, $relation]),
            route('vendors.index'),
            route('vendors.show', $vendor),
            route('vendors.edit', $vendor),
        ];

        $links = [];
        foreach ($screens as $screen) {
            $response = $this->actingAs($manager)->get($screen);
            $response->assertOk();
            $links = [...$links, ...$this->links($this->html($response->getContent()))];
        }

        $links = array_values(array_unique($links));
        $this->assertNotEmpty($links);

        foreach ($links as $link) {
            $response = $this->actingAs($manager)->get($link);
            if ($response->isRedirect() && ($location = $response->headers->get('Location')) !== null) {
                $response = $this->actingAs($manager)->get($location);
            }
            $status = $response->getStatusCode();
            $this->assertTrue($status < 400, "Link $link answered $status.");
        }
    }

    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    private function staff(array $modules): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => $modules,
        ]);
    }

    private function event(): Event
    {
        return Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
        ]);
    }

    private function need(Event $event, string $name, int $quantity, int $price): KebutuhanEvent
    {
        return KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => $name,
            'jumlah' => $quantity,
            'harga' => $price,
        ]);
    }

    private function vendor(string $name, VendorStatus $status = VendorStatus::Aktif): Vendor
    {
        return Vendor::factory()->create([
            'nama_vendor' => $name,
            'status_vendor' => $status,
        ]);
    }

    private function html(string $content): string
    {
        return (string) preg_replace("/\s+/", ' ', $content);
    }

    private function links(string $content): array
    {
        preg_match_all("/<a\b[^>]*href=\"([^\"]+)\"/i", $content, $matches);

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $links = [];

        foreach ($matches[1] as $href) {
            if (str_starts_with($href, '#')) {
                continue;
            }
            $parts = parse_url($href);
            if ($parts === false) {
                continue;
            }
            if (isset($parts['host']) && $parts['host'] !== $appHost) {
                continue;
            }
            $path = $parts['path'] ?? '';
            if ($path === '') {
                continue;
            }
            $links[$path.(isset($parts['query']) ? '?'.$parts['query'] : '')] = true;
        }

        return array_keys($links);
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
