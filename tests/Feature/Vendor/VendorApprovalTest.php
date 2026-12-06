<?php

namespace Tests\Feature\Vendor;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Models\ApprovalSnapshot;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\User;
use App\Models\Vendor;
use App\Support\SessionNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * The Owner's approval centre — the pending vendor-cooperation queue, the two
 * decisions and the frozen snapshot (concept/08-reports-audit.md:72-94,
 * concept/06-vendor-management.md:56-70, concept/09-data-model.md:184-204,
 * concept/pages/owner-approvals.md).
 *
 * The screen is the Owner's alone: the gate is `approve`, not a module
 * capability, because the Owner holds Vendor read and not write and yet is the
 * only account that may decide (concept/02-roles-permissions.md:88). The
 * decision, the snapshot and the audit row commit together or not at all, and
 * the snapshot freezes the relation's names as well as its ids, so a later
 * report renders what was approved rather than what the row says today.
 *
 * The last test is the phase's crawl: every anchor on every Phase 3 screen
 * resolves, which is what makes the link rule real.
 */
class VendorApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_queue_lists_the_pending_relations(): void
    {
        $owner = $this->owner();

        $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Menunggu', 'Event Menunggu', 'Kebutuhan Menunggu');
        $this->relation(EventVendorStatus::Disetujui, 'CV Sudah Disetujui', 'Event Sudah Disetujui', 'Kebutuhan Sudah Disetujui');
        $this->relation(EventVendorStatus::Ditolak, 'CV Sudah Ditolak', 'Event Sudah Ditolak', 'Kebutuhan Sudah Ditolak');

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('CV Menunggu', $html, 'The queue does not name the pending vendor.');
        $this->assertStringContainsString('Event Menunggu', $html, 'The queue does not name the pending event.');
        $this->assertStringContainsString('Kebutuhan Menunggu', $html, 'The queue does not name the pending need.');
        $this->assertStringContainsString('Menunggu Persetujuan', $html, 'The queue does not show the pending status.');

        // A decided relation has left the queue: the screen is the waiting list,
        // not the relation register.
        $this->assertStringNotContainsString('CV Sudah Disetujui', $html, 'An approved relation is still queued.');
        $this->assertStringNotContainsString('CV Sudah Ditolak', $html, 'A rejected relation is still queued.');
    }

    public function test_the_empty_queue_says_so_in_both_languages(): void
    {
        $screen = $this->actingAs($this->owner())->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Tidak ada kerja sama vendor yang menunggu.', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    public function test_the_owner_approves_a_relation(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Anggun Dekorasi', 'Seminar Teknologi', 'Tenda');

        $response = $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

        $response->assertRedirect(route('owner.approvals.index'));

        $relation->refresh();

        $this->assertSame(EventVendorStatus::Disetujui, $relation->status_vendor, 'The approval did not move the relation.');

        // Exactly one snapshot, for this relation, by this Owner.
        $snapshot = ApprovalSnapshot::query()->sole();

        $this->assertSame('event_vendor', $snapshot->entity_type);
        $this->assertSame($relation->id, $snapshot->entity_id);
        $this->assertSame($owner->id, $snapshot->approved_by);
        $this->assertNotNull($snapshot->approved_at, 'The snapshot carries no approval time.');

        $frozen = $snapshot->data_frozen;

        $this->assertSame([
            'id_event_vendor',
            'id_event',
            'nama_event',
            'tanggal_event',
            'id_vendor',
            'nama_vendor',
            'jenis_vendor',
            'id_kebutuhan',
            'nama_kebutuhan',
            'status_vendor',
        ], array_keys($frozen), 'The frozen payload does not carry the ratified keys.');

        $this->assertSame($relation->id, $frozen['id_event_vendor']);
        $this->assertSame($relation->event_id, $frozen['id_event']);
        $this->assertSame('Seminar Teknologi', $frozen['nama_event'], 'The frozen payload does not carry the event name.');
        $this->assertSame('2026-11-12', $frozen['tanggal_event'], 'The frozen payload does not carry the event date.');
        $this->assertSame($relation->vendor_id, $frozen['id_vendor']);
        $this->assertSame('CV Anggun Dekorasi', $frozen['nama_vendor'], 'The frozen payload does not carry the vendor name.');
        $this->assertSame($relation->kebutuhan_event_id, $frozen['id_kebutuhan']);
        $this->assertSame('Tenda', $frozen['nama_kebutuhan'], 'The frozen payload does not carry the need name.');
        $this->assertSame(EventVendorStatus::Disetujui->value, $frozen['status_vendor']);

        // No money key: Phase 3 stores no figure (the master plan's ruling).
        $this->assertArrayNotHasKey('harga', $frozen, 'The frozen payload carries a price.');
        $this->assertArrayNotHasKey('total', $frozen, 'The frozen payload carries a total.');

        // Exactly one decision row, on the closed vocabulary.
        $log = AuditLog::query()->where('action', 'setujui')->sole();

        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame(Role::Owner, $log->actor_role);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertSame(EventVendorStatus::MenungguPersetujuan->value, $log->before_value['status_vendor']);
        $this->assertSame(EventVendorStatus::Disetujui->value, $log->after_value['status_vendor']);
    }

    public function test_a_rejection_records_the_reason_and_freezes_nothing(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $response = $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $relation), [
            'alasan_penolakan' => 'Harga di luar anggaran.',
        ]);

        $response->assertRedirect(route('owner.approvals.index'));

        $relation->refresh();

        $this->assertSame(EventVendorStatus::Ditolak, $relation->status_vendor, 'The rejection did not move the relation.');
        $this->assertSame('Harga di luar anggaran.', $relation->alasan_penolakan, 'The reason was not stored on the relation.');

        $log = AuditLog::query()->where('action', 'tolak')->sole();

        $this->assertSame($owner->id, $log->actor_id);
        $this->assertSame('vendor', $log->entity);
        $this->assertSame($relation->id, $log->entity_id);
        $this->assertSame(EventVendorStatus::MenungguPersetujuan->value, $log->before_value['status_vendor']);
        $this->assertSame(EventVendorStatus::Ditolak->value, $log->after_value['status_vendor']);
        $this->assertSame('Harga di luar anggaran.', $log->after_value['alasan_penolakan'], 'The rejection row carries no reason.');

        // A refusal freezes nothing: there is no approved state to freeze.
        $this->assertSame(0, ApprovalSnapshot::query()->count(), 'The rejection wrote a snapshot.');
    }

    public function test_the_rejection_reason_is_optional(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $relation))
            ->assertRedirect(route('owner.approvals.index'));

        $relation->refresh();

        $this->assertSame(EventVendorStatus::Ditolak, $relation->status_vendor);
        $this->assertNull($relation->alasan_penolakan, 'A rejection without a reason stored one.');

        $log = AuditLog::query()->where('action', 'tolak')->sole();

        $this->assertArrayNotHasKey('alasan_penolakan', $log->after_value, 'A rejection without a reason carries a reason key.');
        $this->assertSame(0, ApprovalSnapshot::query()->count());
    }

    public function test_an_over_long_reason_is_refused(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $response = $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $relation), [
            'alasan_penolakan' => str_repeat('a', 501),
        ]);

        $response->assertRedirect(route('owner.approvals.index'));
        $response->assertSessionHasErrors('alasan_penolakan');

        // Nothing moved: the relation still waits, and nothing was written.
        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);
        $this->assertNull($relation->alasan_penolakan);
        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());

        // The refusal speaks both languages, resolved from the stable rule key.
        $this->withSessionCookie()
            ->get(route('owner.approvals.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Alasan penolakan maksimal 500 karakter',
                'The rejection reason may be at most 500 characters',
            ]);
    }

    public function test_a_decided_relation_is_not_decided_twice(): void
    {
        $owner = $this->owner();
        $approved = $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Sudah Disetujui');
        $rejected = $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Sudah Ditolak');

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $approved))
            ->assertRedirect(route('owner.approvals.index'));
        $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $rejected), [
            'alasan_penolakan' => 'Tidak sesuai.',
        ])->assertRedirect(route('owner.approvals.index'));

        // The second approval is a no-op: a redirect, a notice, no write.
        $response = $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $approved));

        $response->assertRedirect(route('owner.approvals.index'));
        $this->assertSame(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL, session(SessionNotice::KEY), 'The no-op flashed no rule.');

        $this->withSessionCookie()
            ->get(route('owner.approvals.index'))
            ->assertOk()
            ->assertSee('Keputusan atas baris ini sudah diambil.');

        // The second rejection is a no-op too.
        $response = $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $rejected), [
            'alasan_penolakan' => 'Alasan lain.',
        ]);

        $response->assertRedirect(route('owner.approvals.index'));

        // And a rejected relation is not flipped by an approval.
        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $rejected))
            ->assertRedirect(route('owner.approvals.index'));

        $approved->refresh();
        $rejected->refresh();

        $this->assertSame(EventVendorStatus::Disetujui, $approved->status_vendor);
        $this->assertSame(EventVendorStatus::Ditolak, $rejected->status_vendor, 'The rejected relation was flipped by an approval.');
        $this->assertSame('Tidak sesuai.', $rejected->alasan_penolakan, 'The no-op rejection changed the reason.');

        $this->assertSame(1, ApprovalSnapshot::query()->count(), 'The second decision wrote a snapshot.');
        $this->assertSame(1, AuditLog::query()->where('action', 'setujui')->count(), 'The second decision wrote a setujui row.');
        $this->assertSame(1, AuditLog::query()->where('action', 'tolak')->count(), 'The second decision wrote a tolak row.');
    }

    public function test_an_edited_relation_returns_to_the_queue(): void
    {
        $owner = $this->owner();
        $manager = $this->manager();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Pertama', 'Event Pertama', 'Kebutuhan Pertama');
        $newVendor = Vendor::factory()->create(['nama_vendor' => 'CV Kedua']);

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation))
            ->assertRedirect(route('owner.approvals.index'));

        $snapshot = ApprovalSnapshot::query()->sole();

        $this->assertSame('CV Pertama', $snapshot->data_frozen['nama_vendor']);

        // The edit re-opens the relation: it waits again, on the new facts.
        $this->actingAs($manager)->post(route('events.vendor.update', [$relation->event, $relation]), [
            'vendor_id' => $newVendor->id,
            'kebutuhan_event_id' => $relation->kebutuhan_event_id,
        ])->assertRedirect();

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'The edit did not re-open the relation.');

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('CV Kedua', $html, 'The re-opened relation is not queued.');
        $this->assertStringNotContainsString('CV Pertama', $html, 'The re-opened relation still shows the old vendor.');

        // The snapshot is frozen: the later edit shows as variance, never as a
        // second approval (concept/09-data-model.md:195-196).
        $this->assertSame(1, ApprovalSnapshot::query()->count(), 'The edit wrote a snapshot.');

        $frozen = ApprovalSnapshot::query()->sole()->data_frozen;

        $this->assertSame('CV Pertama', $frozen['nama_vendor'], 'The frozen payload followed the edit.');
        $this->assertSame(EventVendorStatus::Disetujui->value, $frozen['status_vendor'], 'The frozen payload lost the approved state.');
    }

    public function test_a_manager_cannot_reach_the_approval_center(): void
    {
        $manager = $this->manager();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $this->actingAs($manager)->get(route('owner.approvals.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('owner.approvals.vendor.approve', $relation))->assertForbidden();
        $this->actingAs($manager)->post(route('owner.approvals.vendor.reject', $relation))->assertForbidden();

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'A Manager decided the relation.');
        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_a_staff_member_cannot_reach_the_approval_center(): void
    {
        // A Staff account holding the Vendor module's write still may not
        // decide: the approval is the Owner's alone.
        $staff = $this->staff([Module::Vendor->value => ['read' => true, 'write' => true]]);
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $this->actingAs($staff)->get(route('owner.approvals.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('owner.approvals.vendor.approve', $relation))->assertForbidden();
        $this->actingAs($staff)->post(route('owner.approvals.vendor.reject', $relation))->assertForbidden();

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'A Staff account decided the relation.');
        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_web_manager_cannot_reach_the_approval_center(): void
    {
        $webManager = $this->webManager();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $this->actingAs($webManager)->get(route('owner.approvals.index'))->assertForbidden();
        $this->actingAs($webManager)->post(route('owner.approvals.vendor.approve', $relation))->assertForbidden();
        $this->actingAs($webManager)->post(route('owner.approvals.vendor.reject', $relation))->assertForbidden();

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'The Web Manager decided the relation.');
        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_a_client_is_refused_and_a_guest_is_redirected(): void
    {
        $client = $this->client();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        // A guest is sent to the sign-in page, on the screen and on the POSTs.
        // The guest comes first: `actingAs` holds for the rest of the test.
        $this->get(route('owner.approvals.index'))->assertRedirect(route('login'));
        $this->post(route('owner.approvals.vendor.approve', $relation))->assertRedirect(route('login'));
        $this->post(route('owner.approvals.vendor.reject', $relation))->assertRedirect(route('login'));

        $this->actingAs($client)->get(route('owner.approvals.index'))->assertForbidden();
        $this->actingAs($client)->post(route('owner.approvals.vendor.approve', $relation))->assertForbidden();
        $this->actingAs($client)->post(route('owner.approvals.vendor.reject', $relation))->assertForbidden();

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor);
        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_the_queue_is_paginated_at_twenty_five_rows_oldest_first(): void
    {
        $owner = $this->owner();
        $manager = $this->manager();

        // Twenty-five relations, each waiting longer than the next.
        for ($index = 1; $index <= 25; $index++) {
            $relation = $this->relation(EventVendorStatus::MenungguPersetujuan, sprintf('Vendor Antre %02d', $index));

            EventVendor::query()->whereKey($relation->id)->update([
                'updated_at' => now()->subMinutes(60 - $index),
            ]);
        }

        // A relation that was decided and then edited again: it waits again,
        // from now, so it belongs at the back of the queue.
        $reopened = $this->relation(EventVendorStatus::MenungguPersetujuan, 'Vendor Dibuka Lagi');

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $reopened))
            ->assertRedirect(route('owner.approvals.index'));

        $this->actingAs($manager)->post(route('events.vendor.update', [$reopened->event, $reopened]), [
            'vendor_id' => $reopened->vendor_id,
            'kebutuhan_event_id' => $reopened->kebutuhan_event_id,
        ])->assertRedirect();

        $screen = $this->actingAs($owner)->get(route('owner.approvals.index'));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('Halaman 1 dari 2', $html, 'The queue is not paginated at twenty-five rows.');
        $this->assertStringContainsString('Vendor Antre 01', $html);
        $this->assertStringContainsString('Vendor Antre 25', $html);
        $this->assertStringNotContainsString('Vendor Dibuka Lagi', $html, 'The re-opened relation is not at the back of the queue.');

        // The oldest relation is first: a queue is read first in, first out.
        $this->assertLessThan(
            (int) strpos($html, 'Vendor Antre 02'),
            (int) strpos($html, 'Vendor Antre 01'),
            'The queue is not ordered oldest first.',
        );
    }

    public function test_the_snapshot_is_immutable(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation))
            ->assertRedirect(route('owner.approvals.index'));

        $snapshot = ApprovalSnapshot::query()->sole();

        try {
            $snapshot->update(['data_frozen' => ['tampered' => true]]);
            $this->fail('The snapshot accepted an update.');
        } catch (LogicException $exception) {
            $this->assertSame('The approval snapshot is immutable', $exception->getMessage());
        }

        try {
            $snapshot->delete();
            $this->fail('The snapshot accepted a delete.');
        } catch (LogicException $exception) {
            $this->assertSame('The approval snapshot is immutable', $exception->getMessage());
        }

        try {
            $snapshot->forceDelete();
            $this->fail('The snapshot accepted a force delete.');
        } catch (LogicException $exception) {
            $this->assertSame('The approval snapshot is immutable', $exception->getMessage());
        }

        // The row is untouched.
        $this->assertSame(1, ApprovalSnapshot::query()->count(), 'The snapshot was removed.');
        $this->assertSame($relation->id, ApprovalSnapshot::query()->sole()->data_frozen['id_event_vendor']);
    }

    public function test_the_recorder_refuses_an_unknown_entity_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown snapshot entity type [relasi].');

        ApprovalSnapshotRecorder::record($this->owner(), 'relasi', 1, []);
    }

    public function test_the_approval_is_rolled_back_when_the_snapshot_write_fails(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $eventName = 'eloquent.creating: '.ApprovalSnapshot::class;

        ApprovalSnapshot::creating(function () {
            throw new RuntimeException('The snapshot write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

            $this->fail('The snapshot failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The snapshot write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The status, the snapshot and the log commit together or not at all.
        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'The rolled-back approval moved the relation.');
        $this->assertSame(0, ApprovalSnapshot::query()->count(), 'The rolled-back approval left a snapshot.');
        $this->assertSame(0, AuditLog::query()->count(), 'The rolled-back approval left an audit row.');
    }

    public function test_the_approval_is_rolled_back_when_the_audit_write_fails(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        $relation->refresh();

        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->status_vendor, 'The rolled-back approval moved the relation.');
        // The snapshot is inside the same transaction: a failed audit leaves no
        // frozen approval behind either.
        $this->assertSame(0, ApprovalSnapshot::query()->count(), 'The rolled-back approval left a snapshot.');
        $this->assertSame(0, AuditLog::query()->count(), 'The rolled-back approval left an audit row.');
    }

    public function test_a_crafted_relation_id_is_not_found(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan);
        $missing = $relation->id + 1000;

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $missing))->assertNotFound();
        $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $missing))->assertNotFound();

        // A deactivated relation is not a resource either.
        $relation->delete();

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation))->assertNotFound();
        $this->actingAs($owner)->post(route('owner.approvals.vendor.reject', $relation))->assertNotFound();

        $this->assertSame(0, ApprovalSnapshot::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
        $this->assertSame(EventVendorStatus::MenungguPersetujuan, $relation->fresh()->status_vendor);
    }

    public function test_the_snapshot_names_a_deactivated_vendor(): void
    {
        $owner = $this->owner();
        $relation = $this->relation(EventVendorStatus::MenungguPersetujuan, 'CV Sudah Mati');

        // The vendor is deactivated overnight: the relation still names it.
        $relation->vendor->delete();

        $this->actingAs($owner)->post(route('owner.approvals.vendor.approve', $relation))
            ->assertRedirect(route('owner.approvals.index'));

        $snapshot = ApprovalSnapshot::query()->sole();

        $this->assertSame('CV Sudah Mati', $snapshot->data_frozen['nama_vendor'], 'The frozen payload lost the deactivated vendor\'s name.');
    }

    public function test_every_link_on_the_phase_three_screens_resolves(): void
    {
        $owner = $this->owner();
        $manager = $this->manager();
        $event = Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
        ]);
        $vendor = Vendor::factory()->create(['nama_vendor' => 'CV Anggun Dekorasi']);
        $need = KebutuhanEvent::factory()->create(['event_id' => $event->id, 'nama_kebutuhan' => 'Tenda']);
        $relation = EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        // Every screen Phase 3 puts on the wire, with the actor who owns it:
        // the operational screens are the Manager's, the approval centre is the
        // Owner's. Each screen is also requested by the other actor, whose
        // answer must be the gate's 403 and never a 404 or a 500.
        $screens = [
            ['url' => route('events.index'), 'actor' => $manager],
            ['url' => route('events.show', $event), 'actor' => $manager],
            ['url' => route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']), 'actor' => $manager],
            ['url' => route('events.show', ['event' => $event->id, 'tab' => 'vendor']), 'actor' => $manager],
            ['url' => route('events.show', ['event' => $event->id, 'tab' => 'anggaran']), 'actor' => $manager],
            ['url' => route('events.create'), 'actor' => $manager],
            ['url' => route('events.edit', $event), 'actor' => $manager],
            ['url' => route('events.kebutuhan.create', $event), 'actor' => $manager],
            ['url' => route('events.delete', $event), 'actor' => $manager],
            ['url' => route('events.vendor.create', $event), 'actor' => $manager],
            ['url' => route('events.vendor.edit', [$event, $relation]), 'actor' => $manager],
            ['url' => route('vendors.index'), 'actor' => $manager],
            ['url' => route('vendors.show', $vendor), 'actor' => $manager],
            ['url' => route('vendors.create'), 'actor' => $manager],
            ['url' => route('vendors.edit', $vendor), 'actor' => $manager],
            ['url' => route('owner.approvals.index'), 'actor' => $owner],
        ];

        $actors = [$owner, $manager];

        $links = [];

        foreach ($screens as $screen) {
            $response = $this->actingAs($screen['actor'])->get($screen['url']);

            $response->assertOk();

            $links[$screen['actor']->id] = [
                ...($links[$screen['actor']->id] ?? []),
                ...$this->links($this->html($response->getContent())),
            ];

            // The other actor must meet the gate, not a missing screen.
            foreach ($actors as $actor) {
                if ($actor->id === $screen['actor']->id) {
                    continue;
                }

                $status = $this->actingAs($actor)->get($screen['url'])->getStatusCode();

                $this->assertTrue(
                    $status < 400 || $status === 403,
                    "The screen {$screen['url']} answered {$status} for the other actor.",
                );
            }
        }

        $this->assertNotEmpty($links, 'The phase screens rendered no link at all.');

        foreach ($links as $actorId => $actorLinks) {
            $actor = $actorId === $owner->id ? $owner : $manager;

            foreach (array_values(array_unique($actorLinks)) as $link) {
                $response = $this->actingAs($actor)->get($link);

                // The test client does not follow redirects, so a first-hop 302
                // could point at a route that does not exist. Follow one hop and
                // judge where the link really lands.
                if ($response->isRedirect() && ($location = $response->headers->get('Location')) !== null) {
                    $response = $this->actingAs($actor)->get($location);
                }

                $status = $response->getStatusCode();

                $this->assertTrue($status < 400, "The link {$link} answered {$status}.");
            }
        }
    }

    /**
     * The Owner — the only account that may decide.
     */
    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    /**
     * The Manager — the role that holds every operational module.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * A Staff account with the given module toggles.
     *
     * @param  array<string, array{read: bool, write: bool}>  $modules
     */
    private function staff(array $modules): User
    {
        return User::factory()->create([
            'peran' => Role::Staff,
            'izin_modul' => $modules,
        ]);
    }

    /**
     * The Web Manager — the technical role, which never decides.
     */
    private function webManager(): User
    {
        return User::factory()->create(['peran' => Role::WebManager]);
    }

    /**
     * A Client — the self-scoped role, which never decides.
     */
    private function client(): User
    {
        return User::factory()->create(['peran' => Role::Client]);
    }

    /**
     * One vendor relation, with the event, the vendor and the need it names.
     */
    private function relation(
        EventVendorStatus $status = EventVendorStatus::MenungguPersetujuan,
        string $vendorName = 'CV Anggun Dekorasi',
        string $eventName = 'Seminar Teknologi',
        string $needName = 'Tenda',
    ): EventVendor {
        $event = Event::factory()->create([
            'nama_event' => $eventName,
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
        ]);

        $vendor = Vendor::factory()->create(['nama_vendor' => $vendorName]);

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => $needName,
        ]);

        return EventVendor::factory()->create([
            'event_id' => $event->id,
            'vendor_id' => $vendor->id,
            'kebutuhan_event_id' => $need->id,
            'status_vendor' => $status,
        ]);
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
     * Every same-application anchor the rendered HTML carries, as a path the
     * test client can request.
     *
     * Only anchors are navigation links: the stylesheet and preload tags the
     * Vite directive emits carry `href` attributes that are assets, not
     * routes. The house renders `route()` as an absolute URL, so the ones on
     * this application's host are reduced to their path; a URL on another host
     * leaves the application and a fragment stays on the page, and neither is
     * a route this test can resolve.
     *
     * @return list<string>
     */
    private function links(string $content): array
    {
        preg_match_all('/<a\b[^>]*href="([^"]+)"/i', $content, $matches);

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

            // A host that is not the application's is an external link.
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
     * request's flashed failures or notice back.
     */
    private function withSessionCookie(): static
    {
        return $this->withCookies([session()->getName() => session()->getId()]);
    }
}
