<?php

namespace Tests\Feature\Event;

use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The event delete — the confirmation screen, the soft delete and the audit
 * rows (concept/05-event-management.md:30,35,75-77,80-82,
 * concept/pages/event-management.md:36-39).
 *
 * The confirmation is a screen, not a JavaScript dialog: the GET changes
 * nothing, and the POST performs the delete. The event and its needs are
 * soft-deleted — the rows and the append-only audit trail keep their
 * referent — and every deactivation carries a `hapus` row on the `event`
 * entity, because the closed vocabulary has no `kebutuhan` entity. The
 * event's budget lines and their expenses go with it: a line is `budget`,
 * and so is its expense, keyed by the line's id — the closed vocabulary has
 * no `pengeluaran` entity. A read-only account gets 403 on the screen and on
 * the POST alike.
 */
class EventDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_delete_asks_for_confirmation(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->need($event, 'Kursi lipat', 200, 50000);
        $this->need($event, 'Panggung', 1, 3000000);

        // The list's Hapus action opens the confirmation screen.
        $list = $this->actingAs($manager)->get(route('events.index'));

        $list->assertOk();

        $row = $this->rowFor($this->html($list->getContent()), 'Seminar Teknologi');

        $this->assertTrue($row !== '', 'The event row was not found.');
        $this->assertTrue(str_contains($row, 'Hapus'), 'The row offers no delete action.');
        $this->assertTrue(
            str_contains($row, 'href="'.route('events.delete', $event).'"'),
            'The delete action does not link to the confirmation screen.',
        );

        // The screen names the event and states the consequence in both
        // languages.
        $screen = $this->actingAs($manager)->get(route('events.delete', $event));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertSame(
            1,
            preg_match('/<header.*?<\/header>/s', $html, $matches),
            'The confirmation screen has no header element.',
        );

        $header = $matches[0];

        $this->assertStringContainsString('Hapus Event', $header, 'The screen does not name its action in Indonesian.');
        $this->assertStringContainsString('Event #'.$event->id, $header, 'The screen does not name the event id.');

        $this->assertStringContainsString('Seminar Teknologi', $html, 'The screen does not name the event.');
        $this->assertStringContainsString('12 November 2026', $html, 'The screen does not render the Indonesian long date.');
        $this->assertStringContainsString('Bandung', $html, 'The screen lost the location.');

        $this->assertStringContainsString(
            'Event ini akan dinonaktifkan.',
            $html,
            'The screen does not state the consequence in Indonesian.',
        );
        $this->assertStringContainsString(
            '2 kebutuhan terkait juga akan dinonaktifkan.',
            $html,
            'The screen does not state the needs consequence and its count in Indonesian.',
        );
        $this->assertStringContainsString(
            'Riwayat audit tetap disimpan.',
            $html,
            'The screen does not say the audit trail is kept in Indonesian.',
        );

        // The screen never claims the delete is permanent: the row survives.
        $this->assertFalse(str_contains($html, 'permanen'), 'The screen claims the delete is permanent.');

        // The GET alone deletes nothing: the event is still in the list and
        // still reachable, and no need was deactivated.
        $after = $this->actingAs($manager)->get(route('events.index'));

        $after->assertOk();
        $this->assertTrue(
            str_contains($this->html($after->getContent()), 'Seminar Teknologi'),
            'Opening the confirmation screen removed the event from the list.',
        );

        $this->actingAs($manager)->get(route('events.show', $event))->assertOk();

        $this->assertNotNull($event->fresh(), 'Opening the confirmation screen deleted the event.');
        $this->assertNull($event->fresh()->deleted_at, 'Opening the confirmation screen soft-deleted the event.');
        $this->assertSame(2, $event->needs()->count(), 'Opening the confirmation screen deactivated a need.');
        $this->assertDatabaseCount('kebutuhan_events', 2);
        $this->assertSame(0, KebutuhanEvent::withTrashed()->whereNotNull('deleted_at')->count(), 'Opening the confirmation screen deactivated a need.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_delete_soft_deletes_the_event(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $response = $this->actingAs($manager)->post(route('events.destroy', $event));

        $response->assertRedirect(route('events.index'));

        // Gone from the register and from the default query...
        $this->assertNull(Event::query()->find($event->id), 'The deleted event is still visible.');

        $list = $this->actingAs($manager)->get(route('events.index'));

        $list->assertOk();
        $this->assertFalse(
            str_contains($this->html($list->getContent()), 'Seminar Teknologi'),
            'The deleted event is still rendered in the list.',
        );

        // ...but the row survives, which is what a soft delete means.
        $trashed = Event::withTrashed()->find($event->id);

        $this->assertNotNull($trashed, 'The event row was destroyed instead of soft-deleted.');
        $this->assertNotNull($trashed->deleted_at, 'The event row carries no deletion time.');
    }

    public function test_the_delete_deactivates_the_event_s_needs(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $kursi = $this->need($event, 'Kursi lipat', 200, 50000);
        $panggung = $this->need($event, 'Panggung', 1, 3000000);

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // The same query the Kebutuhan tab runs returns nothing.
        $this->assertSame(0, $event->needs()->count(), 'A deactivated need is still visible on the Kebutuhan tab.');

        foreach ([$kursi, $panggung] as $need) {
            $trashed = KebutuhanEvent::withTrashed()->find($need->id);

            $this->assertNotNull($trashed, 'The need row was destroyed instead of soft-deleted.');
            $this->assertNotNull($trashed->deleted_at, 'The need row carries no deletion time.');
        }
    }

    public function test_the_delete_leaves_an_already_deactivated_need_untouched(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $live = $this->need($event, 'Kursi lipat', 200, 50000);
        $gone = $this->need($event, 'Panggung', 1, 3000000);

        // A need that was deactivated before the event: its deletion time is
        // set a day back, so deactivating it again would visibly move it.
        $trashedAt = now()->subDay();

        KebutuhanEvent::withTrashed()->whereKey($gone->id)->update(['deleted_at' => $trashedAt]);

        // The delete succeeds on the trashed need rather than failing.
        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // The event and the live need are deactivated with it.
        $this->assertNotNull(Event::withTrashed()->find($event->id)->deleted_at, 'The event was not deactivated.');
        $this->assertNotNull(KebutuhanEvent::withTrashed()->find($live->id)->deleted_at, 'The live need was not deactivated.');

        // The already-deactivated need is not resurrected: its deletion time is
        // the one it already carried.
        $this->assertSame(
            $trashedAt->toDateTimeString(),
            KebutuhanEvent::withTrashed()->find($gone->id)->deleted_at->toDateTimeString(),
            'The delete moved the already-deactivated need\'s deletion time.',
        );

        // One hapus row for the event and one for the live need; none for the
        // need this action did not deactivate.
        $rows = AuditLog::query()->where('action', 'hapus')->get();

        $this->assertSame(2, $rows->count(), 'The delete did not write exactly the event row and the live need row.');

        $needRows = $rows->filter(static fn (AuditLog $log): bool => array_key_exists('id_kebutuhan', $log->before_value ?? []));

        $this->assertSame(1, $needRows->count(), 'The delete audited a need it did not deactivate.');
        $this->assertSame($live->id, $needRows->first()->before_value['id_kebutuhan']);

        $this->assertSame(
            1,
            $rows->filter(static fn (AuditLog $log): bool => array_key_exists('nama_event', $log->before_value ?? []))->count(),
            'The delete did not write the event row.',
        );
    }

    public function test_the_delete_writes_a_hapus_audit_row_for_the_event(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('hapus', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);
        $this->assertSame([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'status_event' => EventStatus::Direncanakan->value,
            'client_id' => null,
        ], $log->before_value);
        $this->assertNull($log->after_value, 'A deletion row carries an after state.');
    }

    public function test_the_delete_writes_a_hapus_audit_row_for_each_deactivated_need(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $kursi = $this->need($event, 'Kursi lipat', 200, 50000);
        $panggung = $this->need($event, 'Panggung', 1, 3000000);

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // One event row and one row per need.
        $this->assertSame(3, AuditLog::query()->where('action', 'hapus')->count());

        // A need row is told apart from the event row by its payload key.
        $needRows = AuditLog::query()
            ->where('action', 'hapus')
            ->get()
            ->filter(static fn (AuditLog $log): bool => array_key_exists('id_kebutuhan', $log->before_value ?? []));

        $this->assertSame(2, $needRows->count(), 'The delete did not write one audit row per deactivated need.');

        $expected = [
            $kursi->id => [
                'id_kebutuhan' => $kursi->id,
                'nama_kebutuhan' => 'Kursi lipat',
                'jumlah' => 200,
                'harga' => 50000,
            ],
            $panggung->id => [
                'id_kebutuhan' => $panggung->id,
                'nama_kebutuhan' => 'Panggung',
                'jumlah' => 1,
                'harga' => 3000000,
            ],
        ];

        foreach ($needRows as $log) {
            $this->assertSame($manager->id, $log->actor_id);
            $this->assertSame('event', $log->entity);
            $this->assertSame($event->id, $log->entity_id);
            $this->assertNull($log->after_value, 'A need deletion row carries an after state.');
            $this->assertSame(
                $expected[$log->before_value['id_kebutuhan']],
                $log->before_value,
                'A need deletion row does not carry the need\'s four fields.',
            );
        }
    }

    public function test_the_audit_trail_survives_the_delete(): void
    {
        $manager = $this->manager();

        // Real rows through the real routes: a creation and an edit, then the
        // delete. The log is append-only, so the first two survive.
        $this->actingAs($manager)->post(route('events.store'), [
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
            'client_id' => '',
        ])->assertRedirect(route('events.index'));

        $event = Event::query()->sole();

        $this->actingAs($manager)->post(route('events.update', $event), $this->eventPayload($event, [
            'status_event' => EventStatus::DalamPersiapan->value,
        ]))->assertRedirect(route('events.index'));

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        $this->assertSame(1, AuditLog::query()->where('action', 'buat')->count(), 'The creation row did not survive the delete.');
        $this->assertSame(1, AuditLog::query()->where('action', 'ubah')->count(), 'The edit row did not survive the delete.');
        $this->assertSame(1, AuditLog::query()->where('action', 'hapus')->count(), 'The delete row was not written.');
        $this->assertSame(3, AuditLog::query()->count(), 'The delete removed a row from the audit trail.');
    }

    public function test_a_read_only_role_cannot_delete(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = $this->event();

        $this->need($event, 'Kursi lipat', 200, 50000);

        // The Owner reviews and tracks: the screen and the POST both refuse it
        // server-side. A hidden control is never the authority.
        $this->actingAs($owner)->get(route('events.delete', $event))->assertForbidden();
        $this->actingAs($owner)->post(route('events.destroy', $event))->assertForbidden();

        // Nothing changed.
        $this->assertNotNull(Event::query()->find($event->id), 'A forged request deleted the event.');
        $this->assertNull($event->fresh()->deleted_at, 'A forged request soft-deleted the event.');
        $this->assertSame(1, $event->needs()->count(), 'A forged request deactivated a need.');
        $this->assertDatabaseCount('audit_logs', 0);

        $list = $this->actingAs($owner)->get(route('events.index'));

        $list->assertOk();
        $this->assertTrue(
            str_contains($this->html($list->getContent()), 'Seminar Teknologi'),
            'The event disappeared from a read-only account\'s list.',
        );
    }

    public function test_a_client_cannot_delete(): void
    {
        $client = User::factory()->create(['peran' => Role::Client]);
        $event = $this->event();

        $this->actingAs($client)->get(route('events.delete', $event))->assertForbidden();
        $this->actingAs($client)->post(route('events.destroy', $event))->assertForbidden();

        $this->assertNotNull(Event::query()->find($event->id), 'A Client deleted the event.');
        $this->assertNull($event->fresh()->deleted_at, 'A Client soft-deleted the event.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_crafted_delete_of_a_non_event_id_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $missing = $event->id + 1000;

        $this->actingAs($manager)->get(route('events.delete', $missing))->assertNotFound();
        $this->actingAs($manager)->post(route('events.destroy', $missing))->assertNotFound();

        // The real event is untouched, and nothing was audited.
        $this->assertNotNull(Event::query()->find($event->id));
        $this->assertNull($event->fresh()->deleted_at, 'A crafted id deleted the event.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_deleted_event_s_detail_is_not_found(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // The deleted event does not come back through its URL.
        $this->actingAs($manager)->get(route('events.show', $event))->assertNotFound();
    }

    public function test_the_delete_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $need = $this->need($event, 'Kursi lipat', 200, 50000);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the event and its needs have been
        // written, so the transaction has something to undo.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('events.destroy', $event));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // No change survives: the event, its needs and the log are as they
        // were.
        $this->assertNotNull(Event::query()->find($event->id), 'The rolled-back delete removed the event.');
        $this->assertNull($event->fresh()->deleted_at, 'The rolled-back delete soft-deleted the event.');
        $this->assertSame(1, $event->needs()->count(), 'The rolled-back delete deactivated a need.');
        $this->assertNull(KebutuhanEvent::withTrashed()->find($need->id)->deleted_at, 'The need carries a deletion time after the rollback.');
        $this->assertDatabaseCount('audit_logs', 0);

        $list = $this->actingAs($manager)->get(route('events.index'));

        $list->assertOk();
        $this->assertTrue(
            str_contains($this->html($list->getContent()), 'Seminar Teknologi'),
            'The rolled-back delete removed the event from the list.',
        );
    }

    public function test_the_delete_deactivates_the_event_s_budget_lines_and_their_expenses(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $sewa = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $konsumsi = $this->budget($event, 'Konsumsi', 5_000_000);

        $expenses = [
            $this->expense($sewa, 1_500_000),
            $this->expense($sewa, 500_000),
            $this->expense($konsumsi, 250_000),
        ];

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // The two queries the register and the tab run return nothing: the
        // lines and the expenses beneath them are gone from the live set.
        $this->assertSame(0, BudgetEvent::query()->count(), 'A budget line is still visible after the event delete.');
        $this->assertSame(0, Pengeluaran::query()->count(), 'An expenditure is still visible after the event delete.');

        // The rows survive: the delete deactivates them, it never destroys
        // them, so the audit trail keeps its referent.
        foreach ([$sewa, $konsumsi] as $budget) {
            $trashed = BudgetEvent::withTrashed()->find($budget->id);

            $this->assertNotNull($trashed, 'The budget line row was destroyed instead of soft-deleted.');
            $this->assertNotNull($trashed->deleted_at, 'The budget line carries no deletion time.');
        }

        foreach ($expenses as $expense) {
            $trashed = Pengeluaran::withTrashed()->find($expense->id);

            $this->assertNotNull($trashed, 'The expenditure row was destroyed instead of soft-deleted.');
            $this->assertNotNull($trashed->deleted_at, 'The expenditure carries no deletion time.');
        }
    }

    public function test_the_delete_leaves_an_already_deactivated_line_and_its_expenses_untouched(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $live = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $gone = $this->budget($event, 'Konsumsi', 5_000_000);

        $liveExpense = $this->expense($live, 1_500_000);
        $goneExpense = $this->expense($gone, 250_000);

        // A line deactivated before the event: its deletion time is set a day
        // back, so deactivating it again would visibly move it.
        $trashedAt = now()->subDay();

        BudgetEvent::withTrashed()->whereKey($gone->id)->update(['deleted_at' => $trashedAt]);

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // The event and the live line with its expense are deactivated with it.
        $this->assertNotNull(Event::withTrashed()->find($event->id)->deleted_at, 'The event was not deactivated.');
        $this->assertNotNull(BudgetEvent::withTrashed()->find($live->id)->deleted_at, 'The live budget line was not deactivated.');
        $this->assertNotNull(Pengeluaran::withTrashed()->find($liveExpense->id)->deleted_at, 'The live expenditure was not deactivated.');

        // The already-deactivated line is not resurrected: its deletion time is
        // the one it already carried.
        $this->assertSame(
            $trashedAt->toDateTimeString(),
            BudgetEvent::withTrashed()->find($gone->id)->deleted_at->toDateTimeString(),
            'The delete moved the already-deactivated line\'s deletion time.',
        );

        // Its expenditure was as unreachable before the delete, and stays as it
        // is: this action did not deactivate it.
        $this->assertNotNull(Pengeluaran::query()->find($goneExpense->id), 'The expenditure of an already-deactivated line was deactivated with it.');
        $this->assertNull(Pengeluaran::query()->find($goneExpense->id)->deleted_at, 'The expenditure of an already-deactivated line carries a deletion time.');

        // No hapus row for either: the delete did not deactivate them.
        $rows = AuditLog::query()->where('action', 'hapus')->where('entity', 'budget')->get();

        $this->assertSame(
            0,
            $rows->filter(static fn (AuditLog $log): bool => ($log->before_value['id_budget'] ?? null) === $gone->id)->count(),
            'The delete audited the already-deactivated line or its expenditure.',
        );

        $this->assertSame(
            0,
            $rows->filter(static fn (AuditLog $log): bool => ($log->before_value['id_pengeluaran'] ?? null) === $goneExpense->id)->count(),
            'The delete audited the expenditure of an already-deactivated line.',
        );
    }

    public function test_the_delete_writes_one_hapus_row_per_budget_line_and_per_expense(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->need($event, 'Kursi lipat', 200, 50000);

        $sewa = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $konsumsi = $this->budget($event, 'Konsumsi', 5_000_000);

        $expenses = [
            $this->expense($sewa, 1_500_000),
            $this->expense($sewa, 500_000),
            $this->expense($konsumsi, 250_000),
        ];

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        // One event row, one need row, one row per line and one per expenditure.
        $this->assertSame(7, AuditLog::query()->where('action', 'hapus')->count(), 'The delete did not write one row per deactivated row.');

        $budgetRows = AuditLog::query()->where('action', 'hapus')->where('entity', 'budget')->get();

        $this->assertSame(5, $budgetRows->count(), 'The delete did not write one row per line and per expenditure.');

        $lineRows = $budgetRows->filter(static fn (AuditLog $log): bool => ! array_key_exists('id_pengeluaran', $log->before_value ?? []));
        $expenseRows = $budgetRows->filter(static fn (AuditLog $log): bool => array_key_exists('id_pengeluaran', $log->before_value ?? []));

        $this->assertSame(2, $lineRows->count(), 'The delete did not write one row per budget line.');
        $this->assertSame(3, $expenseRows->count(), 'The delete did not write one row per expenditure.');

        $expectedLines = [
            $sewa->id => [
                'id_budget' => $sewa->id,
                'id_event' => $event->id,
                'nama_anggaran' => 'Penyewaan Tenda',
                'kategori_biaya' => 'Konsumsi',
                'anggaran' => 10_000_000,
                'keterangan' => $sewa->keterangan,
                'status_budget' => BudgetEventStatus::MenungguPersetujuan->value,
                'catatan_penolakan' => null,
            ],
            $konsumsi->id => [
                'id_budget' => $konsumsi->id,
                'id_event' => $event->id,
                'nama_anggaran' => 'Konsumsi',
                'kategori_biaya' => 'Konsumsi',
                'anggaran' => 5_000_000,
                'keterangan' => $konsumsi->keterangan,
                'status_budget' => BudgetEventStatus::MenungguPersetujuan->value,
                'catatan_penolakan' => null,
            ],
        ];

        // The line's own facts, spelled out: the restated payload carries the
        // eight fields the register's payload carries, in the same order.
        foreach ($lineRows as $log) {
            $budgetId = $log->before_value['id_budget'];

            $this->assertSame($budgetId, $log->entity_id, 'A budget line row is not keyed by the line\'s id.');
            $this->assertSame($expectedLines[$budgetId], $log->before_value, 'A budget line row does not carry the line\'s eight fields.');
            $this->assertNull($log->after_value, 'A deletion row carries an after state.');
        }

        // Each expenditure row carries its own five facts: the three rows are
        // told apart by their figures and by their line, not by their id alone.
        $expectedExpenses = [
            $expenses[0]->id => [
                'id_pengeluaran' => $expenses[0]->id,
                'id_budget' => $sewa->id,
                'tanggal_pengeluaran' => '2026-11-01',
                'jumlah' => 1_500_000,
                'keterangan' => 'Uang muka',
            ],
            $expenses[1]->id => [
                'id_pengeluaran' => $expenses[1]->id,
                'id_budget' => $sewa->id,
                'tanggal_pengeluaran' => '2026-11-01',
                'jumlah' => 500_000,
                'keterangan' => 'Uang muka',
            ],
            $expenses[2]->id => [
                'id_pengeluaran' => $expenses[2]->id,
                'id_budget' => $konsumsi->id,
                'tanggal_pengeluaran' => '2026-11-01',
                'jumlah' => 250_000,
                'keterangan' => 'Uang muka',
            ],
        ];

        foreach ($expenseRows as $log) {
            $this->assertSame($log->before_value['id_budget'], $log->entity_id, 'An expenditure row is not keyed by its line\'s id.');

            $this->assertNull($log->after_value, 'A deletion row carries an after state.');
        }

        // The three rows as a set: one row per expenditure, each carrying its
        // own figures and its own line. Read back by the row's own id, the
        // expectation would be whatever the row itself claims.
        $this->assertSame(
            collect($expectedExpenses)->sortBy('id_pengeluaran')->values()->all(),
            $expenseRows->map(static fn (AuditLog $log): array => $log->before_value)->sortBy('id_pengeluaran')->values()->all(),
            'The expenditure rows do not carry their own five facts.',
        );

        $this->assertSame($expenses[0]->budget_event_id, $sewa->id);
        $this->assertSame($expenses[2]->budget_event_id, $konsumsi->id);
    }

    public function test_the_confirmation_screen_states_the_budget_and_expenditure_counts(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->need($event, 'Kursi lipat', 200, 50000);

        $sewa = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $konsumsi = $this->budget($event, 'Konsumsi', 5_000_000);

        $this->expense($sewa, 1_500_000);
        $this->expense($sewa, 500_000);
        $this->expense($konsumsi, 250_000);

        // A fourth expenditure, deactivated before the screen is opened: it is
        // not part of this action's reach, so it is not counted. The screen
        // states the live rows only.
        $deactivated = $this->expense($sewa, 750_000);

        Pengeluaran::withTrashed()->whereKey($deactivated->id)->update(['deleted_at' => now()->subDay()]);

        $screen = $this->actingAs($manager)->get(route('events.delete', $event));

        $screen->assertOk();

        $html = $this->html($screen->getContent());

        $this->assertStringContainsString('2 anggaran terkait juga akan dinonaktifkan.', $html, 'The screen does not state the budget count in Indonesian.');
        $this->assertStringContainsString('3 pengeluaran terkait juga akan dinonaktifkan.', $html, 'The screen does not state the expenditure count in Indonesian.');

        // The needs line still renders: the budget half is added beside it.
        $this->assertStringContainsString('1 kebutuhan terkait juga akan dinonaktifkan.', $html, 'The screen lost the needs consequence.');

        // The screen never claims the delete is permanent: the rows survive.
        $this->assertFalse(str_contains($html, 'permanen'), 'The screen claims the delete is permanent.');

        // An event with no budget states zero — and the GET still deletes
        // nothing.
        $fresh = $this->event();

        $freshScreen = $this->actingAs($manager)->get(route('events.delete', $fresh));

        $freshScreen->assertOk();

        $freshHtml = $this->html($freshScreen->getContent());

        $this->assertStringContainsString('0 anggaran terkait juga akan dinonaktifkan.', $freshHtml, 'The screen does not state a zero budget count.');

        $this->assertNotNull(Event::query()->find($fresh->id), 'Opening the confirmation screen deleted the event.');
        $this->assertNull($fresh->fresh()->deleted_at, 'Opening the confirmation screen soft-deleted the event.');
        $this->assertSame(2, BudgetEvent::query()->count(), 'Opening the confirmation screen deactivated a budget line.');
        $this->assertSame(3, Pengeluaran::query()->count(), 'Opening the confirmation screen deactivated an expenditure.');
    }

    public function test_the_delete_payload_matches_the_creating_screen_s_payload(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        // A frozen clock makes the expenditure's date exact: the request
        // refuses a date in the future, so the fixture has to sit on a known
        // side of "today".
        $this->travelTo(Carbon::parse('2026-11-20 09:00:00'));

        // A line and an expenditure created through the real routes, so the
        // payloads the creating screens wrote are the ones the delete has to
        // reproduce.
        $this->actingAs($manager)->post(route('budgets.store'), [
            'event_id' => $event->id,
            'nama_anggaran' => 'Penyewaan Tenda',
            'kategori_biaya' => 'Penyewaan',
            'anggaran' => 10_000_000,
            'keterangan' => 'Sewa tenda untuk seminar.',
        ])->assertRedirect(route('budgets.index'));

        $budget = BudgetEvent::query()->sole();

        $this->actingAs($manager)->post(route('budgets.pengeluaran.store', $budget), [
            'tanggal_pengeluaran' => '2026-11-12',
            'jumlah' => 1_500_000,
            'keterangan' => 'Pembayaran sewa tenda.',
        ])->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));

        $expense = Pengeluaran::query()->sole();

        $created = AuditLog::query()->where('action', 'buat')->get();

        $lineCreated = $created->first(static fn (AuditLog $log): bool => ! array_key_exists('id_pengeluaran', $log->after_value ?? []));
        $expenseCreated = $created->first(static fn (AuditLog $log): bool => array_key_exists('id_pengeluaran', $log->after_value ?? []));

        $this->assertNotNull($lineCreated, 'The budget creation wrote no audit row.');
        $this->assertNotNull($expenseCreated, 'The expenditure creation wrote no audit row.');

        $this->actingAs($manager)->post(route('events.destroy', $event))->assertRedirect(route('events.index'));

        $deleted = AuditLog::query()->where('action', 'hapus')->where('entity', 'budget')->get();

        $lineDeleted = $deleted->first(static fn (AuditLog $log): bool => ! array_key_exists('id_pengeluaran', $log->before_value ?? []));
        $expenseDeleted = $deleted->first(static fn (AuditLog $log): bool => array_key_exists('id_pengeluaran', $log->before_value ?? []));

        $this->assertNotNull($lineDeleted, 'The delete wrote no row for the budget line.');
        $this->assertNotNull($expenseDeleted, 'The delete wrote no row for the expenditure.');

        // The drift guard: this controller's restated payloads are identical to
        // the ones the creating screens wrote.
        $this->assertSame($lineCreated->after_value, $lineDeleted->before_value, 'The delete\'s budget payload differs from the creating screen\'s payload.');
        $this->assertSame($expenseCreated->after_value, $expenseDeleted->before_value, 'The delete\'s expenditure payload differs from the creating screen\'s payload.');
    }

    public function test_a_staff_member_without_budgeting_write_can_still_delete_an_event_with_budgets(): void
    {
        // A Staff account with the event module only: the budgeting module was
        // never granted to it.
        $staff = $this->staff([
            'event' => ['read' => true, 'write' => true],
        ]);

        $event = $this->event();

        $budget = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $expense = $this->expense($budget, 1_500_000);

        // The cascade is a consequence of the delete the account was already
        // authorised to perform, not a second permission.
        $response = $this->actingAs($staff)->post(route('events.destroy', $event));

        $response->assertRedirect(route('events.index'));

        $this->assertNotNull(Event::withTrashed()->find($event->id)->deleted_at, 'The event was not deactivated.');
        $this->assertNotNull(BudgetEvent::withTrashed()->find($budget->id)->deleted_at, 'The budget line was not deactivated.');
        $this->assertNotNull(Pengeluaran::withTrashed()->find($expense->id)->deleted_at, 'The expenditure was not deactivated.');
    }

    public function test_the_delete_rolls_back_the_budget_sweep_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $budget = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $expense = $this->expense($budget, 1_500_000);

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails on the budget's own row, so the transaction
        // has the whole sweep to undo.
        AuditLog::creating(function (AuditLog $log): void {
            if ($log->entity === 'budget') {
                throw new RuntimeException('The audit write fails.');
            }
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('events.destroy', $event));

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // No change survives: the event, its lines, its expenditures and the
        // log are as they were.
        $this->assertNotNull(Event::query()->find($event->id), 'The rolled-back delete removed the event.');
        $this->assertNull($event->fresh()->deleted_at, 'The rolled-back delete soft-deleted the event.');
        $this->assertNull(BudgetEvent::withTrashed()->find($budget->id)->deleted_at, 'The budget line carries a deletion time after the rollback.');
        $this->assertNull(Pengeluaran::withTrashed()->find($expense->id)->deleted_at, 'The expenditure carries a deletion time after the rollback.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_every_link_on_the_event_screens_resolves(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $this->need($event, 'Kursi lipat', 200, 50000);

        // Every screen this task's flow touches: the register, the detail with
        // its Kebutuhan tab, the confirmation screen, and the three forms that
        // carry the flow's write links.
        $screens = [
            route('events.index'),
            route('events.show', $event),
            route('events.delete', $event),
            route('events.create'),
            route('events.edit', $event),
            route('events.kebutuhan.create', $event),
        ];

        $links = [];

        foreach ($screens as $screen) {
            $response = $this->actingAs($manager)->get($screen);

            $response->assertOk();

            $links = [...$links, ...$this->links($this->html($response->getContent()))];
        }

        $links = array_values(array_unique($links));

        $this->assertNotEmpty($links, 'The event screens rendered no link at all.');

        foreach ($links as $link) {
            $response = $this->actingAs($manager)->get($link);

            // The test client does not follow redirects, so a first-hop 302
            // could point at a route that does not exist. Follow one hop and
            // judge where the link really lands.
            if ($response->isRedirect() && ($location = $response->headers->get('Location')) !== null) {
                $response = $this->actingAs($manager)->get($location);
            }

            $status = $response->getStatusCode();

            // A success; never a 500 from a route that does not exist.
            $this->assertTrue($status < 400, "The link {$link} answered {$status}.");
        }
    }

    /**
     * The phase's closing sweep: every link the four screens this phase built
     * or filled render resolves — as the Manager and as the Owner.
     *
     * The Owner is the read-only half of the same screens, so the crawl runs
     * twice: a link that resolves for one actor and not for the other is a
     * defect the single-actor crawl would never see.
     */
    public function test_every_link_on_the_phase_s_screens_resolves(): void
    {
        $manager = $this->manager();
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = $this->event();

        $need = $this->need($event, 'Kursi lipat', 200, 50000);

        // A vendor relation, so the Vendor tab renders a row rather than its
        // own empty state.
        EventVendor::factory()->create([
            'event_id' => $event->id,
            'kebutuhan_event_id' => $need->id,
        ]);

        // A budget line with two expenses, one of them edited once, so its
        // `ubah` screen is reachable with a row that has a history.
        $budget = $this->budget($event, 'Penyewaan Tenda', 10_000_000);
        $expense = $this->expense($budget, 1_500_000);
        $edited = $this->expense($budget, 500_000);

        $this->actingAs($manager)->post(route('budgets.pengeluaran.update', [$budget, $edited]), [
            'tanggal_pengeluaran' => '2026-10-20',
            'jumlah' => 500_000,
            'keterangan' => 'Uang muka',
        ])->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'anggaran']));

        // Every screen this phase adds or fills, plus the event screens it
        // extends. The Manager may not open the approval center, so that
        // screen belongs to the Owner's crawl alone.
        $managerScreens = [
            route('events.index'),
            route('events.show', $event),
            route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']),
            route('events.show', ['event' => $event->id, 'tab' => 'vendor']),
            route('events.show', ['event' => $event->id, 'tab' => 'anggaran']),
            route('events.delete', $event),
            route('events.create'),
            route('events.edit', $event),
            route('events.kebutuhan.create', $event),
            route('budgets.index'),
            route('budgets.create', ['event' => $event->id]),
            route('budgets.edit', $budget),
            route('budgets.pengeluaran.create', $budget),
            route('budgets.pengeluaran.edit', [$budget, $expense]),
        ];

        // The Owner's read-only half, including the screen only the Owner may
        // open. Every write screen is deliberately absent.
        $ownerScreens = [
            route('events.index'),
            route('events.show', ['event' => $event->id, 'tab' => 'anggaran']),
            route('budgets.index'),
            route('owner.approvals.index'),
        ];

        $crawls = [
            ['actor' => $manager, 'screens' => $managerScreens],
            ['actor' => $owner, 'screens' => $ownerScreens],
        ];

        foreach ($crawls as ['actor' => $actor, 'screens' => $screens]) {
            $links = [];

            foreach ($screens as $screen) {
                $response = $this->actingAs($actor)->get($screen);

                $response->assertOk();

                $links = [...$links, ...$this->links($this->html($response->getContent()))];
            }

            $links = array_values(array_unique($links));

            $this->assertNotEmpty($links, 'The phase screens rendered no link at all.');

            foreach ($links as $link) {
                $response = $this->actingAs($actor)->get($link);

                // The test client does not follow redirects, so a first-hop 302
                // could point at a route that does not exist. Follow one hop and
                // judge where the link really lands.
                if ($response->isRedirect() && ($location = $response->headers->get('Location')) !== null) {
                    $response = $this->actingAs($actor)->get($location);
                }

                $status = $response->getStatusCode();

                // A success; never a 500 from a route that does not exist.
                $this->assertTrue($status < 400, "The link {$link} answered {$status}.");
            }
        }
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
     * A Staff account with exactly the module toggles the caller names.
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
     * The event the delete removes, with the specification's own facts.
     */
    private function event(): Event
    {
        return Event::factory()->create([
            'nama_event' => 'Seminar Teknologi',
            'tanggal_event' => '2026-11-12',
            'lokasi' => 'Bandung',
            'deskripsi' => 'Seminar tahunan untuk mitra.',
        ]);
    }

    /**
     * One need of the event, with the facts the audit row must carry.
     */
    private function need(Event $event, string $name, int $quantity, int $price): KebutuhanEvent
    {
        return KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => $name,
            'jumlah' => $quantity,
            'harga' => $price,
        ]);
    }

    /**
     * A budget line of the event, with the specification's own figures
     * available to the caller.
     */
    private function budget(Event $event, string $name = 'Konsumsi', int $amount = 10_000_000): BudgetEvent
    {
        return BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'nama_anggaran' => $name,
            'kategori_biaya' => 'Konsumsi',
            'anggaran' => $amount,
        ]);
    }

    /**
     * One live expense of a line.
     */
    private function expense(BudgetEvent $budget, int $amount = 1_000_000): Pengeluaran
    {
        return Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'tanggal_pengeluaran' => '2026-11-01',
            'jumlah' => $amount,
            'keterangan' => 'Uang muka',
        ]);
    }

    /**
     * An edit payload, as the browser submits it, with the given overrides.
     *
     * The event update route requires the whole payload, so the unchanged
     * fields are carried along.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function eventPayload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'nama_event' => $event->nama_event,
            'tanggal_event' => $event->tanggal_event->toDateString(),
            'lokasi' => $event->lokasi,
            'deskripsi' => $event->deskripsi,
            'status_event' => $event->status_event->value,
            'client_id' => $event->client_id === null ? '' : (string) $event->client_id,
        ], $overrides);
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
     * The rendered table row of one event, or an empty string when no row
     * carries the event's name.
     */
    private function rowFor(string $content, string $eventName): string
    {
        foreach (explode('<tr', $content) as $row) {
            if (str_contains($row, $eventName)) {
                return $row;
            }
        }

        return '';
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
}
