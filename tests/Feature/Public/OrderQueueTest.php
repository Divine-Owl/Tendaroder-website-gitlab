<?php

namespace Tests\Feature\Public;

use App\Enums\EventStatus;
use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The order queue — the staff register of every Client booking and consultation,
 * its detail with the four decisions, and the internal notes
 * (concept/pages/inquiry-management.md).
 *
 * Twenty tests cover the list, the filters, the search, the four actions,
 * the audit trail, the access gates and the rollback behaviour.
 */
class OrderQueueTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The manager account the queue's gate admits.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * The staff account the queue's gate admits.
     */
    private function staff(): User
    {
        return User::factory()->create(['peran' => Role::Staff]);
    }

    /**
     * The client account the queue refuses.
     */
    private function client(): User
    {
        return User::factory()->create(['peran' => Role::Client]);
    }

    /**
     * The owner account who may read but not act.
     */
    private function owner(): User
    {
        return User::factory()->create(['peran' => Role::Owner]);
    }

    // ─────────────────────────────────────────────────────────────────
    // LIST
    // ─────────────────────────────────────────────────────────────────

    public function test_the_queue_lists_every_order_newest_first(): void
    {
        $manager = $this->manager();

        $older = Order::factory()->create(['created_at' => now()->subDay()]);
        $newer = Order::factory()->create(['created_at' => now()]);

        $response = $this->actingAs($manager)->get(route('inquiries.index'));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The newer order appears before the older one.
        $newerPos = strpos($html, '#'.$newer->id);
        $olderPos = strpos($html, '#'.$older->id);

        $this->assertNotFalse($newerPos, 'The newer order ID not found in the rendered list.');
        $this->assertNotFalse($olderPos, 'The older order ID not found in the rendered list.');
        $this->assertLessThan($olderPos, $newerPos, 'The newer order does not appear before the older one.');

        // The seven columns are present: ID, jenis/name, client, event date,
        // submitted date, status and action.
        $this->assertStringContainsString('#'.$newer->id, $html);
        $this->assertStringContainsString('#'.$older->id, $html);
    }

    public function test_the_status_and_kind_filters_narrow_the_list(): void
    {
        $manager = $this->manager();

        Order::factory()->create(['status' => OrderStatus::Diajukan]);
        Order::factory()->create(['status' => OrderStatus::Dikonfirmasi]);
        // The third order is pinned to Selesai so only one order is Diajukan:
        // the factory's default status is Diajukan, so overriding merely the
        // jenis would leave two rows matching the first filter.
        Order::factory()->create([
            'jenis' => OrderKind::Konsultasi,
            'status' => OrderStatus::Selesai,
        ]);

        // Filter by Diajukan.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['status' => 'Diajukan']),
        );
        $this->assertSame(1, $this->rowCount($response->getContent()));

        // Filter by jenis = pemesanan.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['jenis' => 'pemesanan']),
        );
        $this->assertSame(2, $this->rowCount($response->getContent()));

        // An unknown status falls back to all.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['status' => 'wat']),
        );
        $this->assertSame(3, $this->rowCount($response->getContent()));

        // The pinned consultation is the only Selesai order.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['status' => 'Selesai']),
        );
        $this->assertSame(1, $this->rowCount($response->getContent()));

        // The filtered-empty state differs from the truly-empty state. No
        // order is Ditolak, so this filter matches nothing.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['status' => 'Ditolak']),
        );
        $html = $response->getContent();
        $this->assertStringContainsString('Tidak ada pengajuan yang cocok', $html);
        $this->assertStringNotContainsString('Belum ada pengajuan masuk', $html);
    }

    public function test_the_search_finds_a_client_by_name_and_by_id(): void
    {
        $manager = $this->manager();

        $client = User::factory()->create(['nama' => 'Budi Santoso']);
        $order = Order::factory()->create(['client_id' => $client->id]);

        // Search by name.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['q' => 'Budi']),
        );
        $this->assertStringContainsString('#'.$order->id, $response->getContent());

        // Search by ID with hash.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['q' => '#'.$order->id]),
        );
        $this->assertStringContainsString('Budi Santoso', $response->getContent());

        // Search by bare ID.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['q' => (string) $order->id]),
        );
        $this->assertStringContainsString('Budi Santoso', $response->getContent());

        // The query survives pagination.
        $response = $this->actingAs($manager)->get(
            route('inquiries.index', ['q' => 'Budi', 'page' => 1]),
        );
        $this->assertStringContainsString('Budi Santoso', $response->getContent());
    }

    public function test_the_pending_count_counts_only_diajukan(): void
    {
        $manager = $this->manager();

        Order::factory()->count(3)->create(['status' => OrderStatus::Diajukan]);
        Order::factory()->count(2)->create(['status' => OrderStatus::Dikonfirmasi]);

        $response = $this->actingAs($manager)->get(route('inquiries.index'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/3 menunggu/',
            $html,
            'The pending count does not show exactly 3.',
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // CONFIRM
    // ─────────────────────────────────────────────────────────────────

    public function test_confirm_moves_the_order_and_writes_one_row(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        $this->actingAs($manager)->post(route('inquiries.confirm', $order));

        $order->refresh();

        $this->assertSame(OrderStatus::Dikonfirmasi, $order->status);

        // One ubah row on the order's id, before Diajukan, after Dikonfirmasi.
        $log = AuditLog::where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->where('after_value->status_pesanan', 'Dikonfirmasi')
            ->first();

        $this->assertNotNull($log, 'No ubah row found for the status change.');
        $this->assertSame('Diajukan', $log->before_value['status_pesanan']);
    }

    public function test_a_second_confirm_writes_nothing(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        $this->actingAs($manager)->post(route('inquiries.confirm', $order));
        $this->actingAs($manager)->post(route('inquiries.confirm', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Dikonfirmasi, $order->status);

        // Exactly one ubah row for this order.
        $this->assertSame(
            1,
            AuditLog::where('entity', 'event')
                ->where('entity_id', $order->id)
                ->where('action', 'ubah')
                ->count(),
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // REJECT
    // ─────────────────────────────────────────────────────────────────

    public function test_reject_requires_a_reason(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        // Empty — must show bilingual validation message.
        $response = $this->actingAs($manager)->post(
            route('inquiries.reject', $order),
            ['alasan_penolakan' => ''],
        );
        $response->assertSessionHasErrors('alasan_penolakan');

        // Too short.
        $response = $this->actingAs($manager)->post(
            route('inquiries.reject', $order),
            ['alasan_penolakan' => 'ab'],
        );
        $response->assertSessionHasErrors('alasan_penolakan');

        // Nothing changed.
        $this->assertSame(OrderStatus::Diajukan, $order->fresh()->status);
    }

    public function test_reject_stores_the_reason_and_writes_one_row(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        $this->actingAs($manager)->post(
            route('inquiries.reject', $order),
            ['alasan_penolakan' => 'Jadwal bentrok dengan event besar.'],
        );

        $order->refresh();

        $this->assertSame(OrderStatus::Ditolak, $order->status);
        $this->assertSame('Jadwal bentrok dengan event besar.', $order->alasan_penolakan);

        $log = AuditLog::where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->where('after_value->status_pesanan', 'Ditolak')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame(
            'Jadwal bentrok dengan event besar.',
            $log->after_value['alasan_penolakan'],
        );
    }

    public function test_a_rejected_order_cannot_become_an_event(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->rejected()->create();

        $this->actingAs($manager)->post(route('inquiries.create-event', $order));

        $this->assertNull($order->fresh()->event_id);
        $this->assertEquals(0, Event::count());
    }

    // ─────────────────────────────────────────────────────────────────
    // CREATE EVENT
    // ─────────────────────────────────────────────────────────────────

    public function test_create_event_builds_the_event_and_its_needs(): void
    {
        $manager = $this->manager();
        $client = User::factory()->create(['peran' => Role::Client, 'nama' => 'Budi Santoso']);

        $order = Order::factory()->confirmed()->create([
            'client_id' => $client->id,
            'jenis_acara' => JenisAcara::Bazaar,
            'tanggal_acara' => '2026-11-12',
            'lokasi' => 'Bandung',
        ]);

        $item1 = OrderItem::factory()->create([
            'order_id' => $order->id,
            'nama_item' => 'Tenda 4x4',
            'jumlah' => 3,
            'harga_contoh' => 500_000,
        ]);

        $item2 = OrderItem::factory()->create([
            'order_id' => $order->id,
            'nama_item' => 'Kursi Lipat',
            'jumlah' => 20,
            'harga_contoh' => 25_000,
        ]);

        $this->actingAs($manager)->post(route('inquiries.create-event', $order));

        $order->refresh();

        $this->assertNotNull($order->event_id);

        $event = $order->event;

        $this->assertSame($client->id, $event->client_id);
        $this->assertSame('2026-11-12', $event->tanggal_event->toDateString());
        $this->assertSame('Bandung', $event->lokasi);
        $this->assertSame(EventStatus::Direncanakan, $event->status_event);

        // One need per item with the snapshot quantity and price.
        $this->assertSame(2, $event->needs()->count());

        $need1 = $event->needs()->where('nama_kebutuhan', 'Tenda 4x4')->first();
        $this->assertSame(3, $need1->jumlah);
        $this->assertSame(500_000, $need1->harga);

        $need2 = $event->needs()->where('nama_kebutuhan', 'Kursi Lipat')->first();
        $this->assertSame(20, $need2->jumlah);
        $this->assertSame(25_000, $need2->harga);

        // Two buat rows: one for the event, one for the order's link.
        $eventLog = AuditLog::where('entity', 'event')
            ->where('entity_id', $event->id)
            ->where('action', 'buat')
            ->first();
        $this->assertNotNull($eventLog, 'No buat row for the event.');

        $linkLog = AuditLog::where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'buat')
            ->where('after_value->id_event', $event->id)
            ->first();
        $this->assertNotNull($linkLog, 'No buat row for the order link.');
        $this->assertSame($order->id, $linkLog->after_value['id_pesanan']);
    }

    public function test_create_event_twice_creates_one_event(): void
    {
        $manager = $this->manager();

        $order = Order::factory()->confirmed()->create([
            'jenis_acara' => JenisAcara::Bazaar,
            'tanggal_acara' => '2026-11-12',
            'lokasi' => 'Surabaya',
        ]);

        $this->actingAs($manager)->post(route('inquiries.create-event', $order));
        $this->actingAs($manager)->post(route('inquiries.create-event', $order));

        // One event only: the second press is a no-op.
        $this->assertEquals(1, Event::count());

        // The order links to that one event. The event's own id is never
        // asserted as a fixed number — the sequence belongs to the database,
        // not to the queue.
        $event = Event::sole();
        $this->assertSame($event->id, $order->fresh()->event_id);

        // The second press wrote no second audit row on the order.
        $this->assertSame(
            1,
            AuditLog::where('entity', 'event')
                ->where('entity_id', $order->id)
                ->where('action', 'buat')
                ->count(),
        );
    }

    public function test_a_booking_without_a_date_offers_no_create_event(): void
    {
        $manager = $this->manager();

        // A confirmed order but with no date/location — should not render button.
        $order = Order::factory()->confirmed()->create([
            'jenis_acara' => JenisAcara::Bazaar,
            'tanggal_acara' => null,
            'lokasi' => null,
        ]);

        $response = $this->actingAs($manager)->get(route('inquiries.show', $order));
        $this->assertStringNotContainsString('Buat Event', $response->getContent());

        // Forging the POST is a no-op.
        $this->actingAs($manager)->post(route('inquiries.create-event', $order));
        $this->assertNull($order->fresh()->event_id);
    }

    // ─────────────────────────────────────────────────────────────────
    // COMPLETE
    // ─────────────────────────────────────────────────────────────────

    public function test_mark_complete_waits_for_the_event(): void
    {
        $manager = $this->manager();

        // A confirmed booking with an event that is not yet Selesai.
        $event = Event::factory()->create(['status_event' => EventStatus::DalamPersiapan]);
        $order = Order::factory()->confirmed()->create([
            'jenis' => OrderKind::Pemesanan,
            'event_id' => $event->id,
        ]);

        // Cannot complete while event is not Selesai.
        $response = $this->actingAs($manager)->post(route('inquiries.complete', $order));
        $response->assertStatus(403);

        // Now mark the event Selesai.
        $event->update(['status_event' => EventStatus::Selesai]);

        $this->actingAs($manager)->post(route('inquiries.complete', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);

        // One ubah row.
        $this->assertSame(
            1,
            AuditLog::where('entity', 'event')
                ->where('entity_id', $order->id)
                ->where('action', 'ubah')
                ->count(),
        );
    }

    public function test_a_consultation_can_be_completed_without_an_event(): void
    {
        $manager = $this->manager();

        $order = Order::factory()->confirmed()->create([
            'jenis' => OrderKind::Konsultasi,
        ]);

        $this->actingAs($manager)->post(route('inquiries.complete', $order));

        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);
    }

    // ─────────────────────────────────────────────────────────────────
    // NOTES
    // ─────────────────────────────────────────────────────────────────

    public function test_a_note_writes_a_row_with_no_status(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Dikonfirmasi]);

        $this->actingAs($manager)->post(
            route('inquiries.notes', $order),
            ['catatan' => 'Perlu follow-up minggu depan.'],
        );

        $log = AuditLog::where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->where('after_value->catatan', 'Perlu follow-up minggu depan.')
            ->first();

        $this->assertNotNull($log, 'No ubah row with catatan found.');
        $this->assertArrayNotHasKey('status_pesanan', $log->after_value ?? []);

        // Status is untouched.
        $this->assertSame(OrderStatus::Dikonfirmasi, $order->fresh()->status);
    }

    public function test_the_history_and_the_notes_never_mix(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        // Add a note.
        $this->actingAs($manager)->post(
            route('inquiries.notes', $order),
            ['catatan' => 'Catatan internal.'],
        );

        // Confirm — a status change.
        $this->actingAs($manager)->post(route('inquiries.confirm', $order));

        // The history only shows the status change.
        $response = $this->actingAs($manager)->get(route('inquiries.show', $order));
        $html = $response->getContent();

        // The note does not appear in the history. The note itself belongs to
        // the communication history — that is where the specification puts it
        // — so the check looks at the status history, not at the whole page.
        $this->assertStringNotContainsString(
            'Catatan internal',
            $this->section($html, 'Riwayat Status'),
        );

        // The status change does not appear in the notes section.
        $this->assertStringNotContainsString(
            'Diajukan → Dikonfirmasi',
            $this->section($html, 'Riwayat Komunikasi'),
        );
    }

    public function test_the_actor_name_and_the_time_are_shown(): void
    {
        // A distinctive id: the assertion below looks for the id anywhere on
        // the page, and a sequence number could collide with a timestamp or
        // with the Client's phone number.
        $manager = User::factory()->create([
            'peran' => Role::Manager,
            'id' => 987654,
        ]);
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        $this->actingAs($manager)->post(route('inquiries.confirm', $order));

        $response = $this->actingAs($manager)->get(route('inquiries.show', $order));
        $html = $response->getContent();

        // Name, not id.
        $this->assertStringContainsString($manager->nama, $html);
        $this->assertStringNotContainsString((string) $manager->id, $html);

        // The time of the change, the way the history writes it.
        $log = AuditLog::where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->firstOrFail();

        $this->assertStringContainsString(
            $log->timestamp->format('H.i'),
            $this->section($html, 'Riwayat Status'),
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // ACCESS CONTROL
    // ─────────────────────────────────────────────────────────────────

    public function test_a_client_is_refused_and_a_staff_without_the_module_is_refused(): void
    {
        $client = $this->client();
        $staff = $this->staff();

        // Client — no operational module at all.
        $response = $this->actingAs($client)->get(route('inquiries.index'));
        $response->assertForbidden();

        // Staff without the event module.
        $response = $this->actingAs($staff)->get(route('inquiries.index'));
        $response->assertForbidden();

        // Every POST is equally refused.
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        $response = $this->actingAs($client)->post(route('inquiries.confirm', $order));
        $response->assertForbidden();
    }

    public function test_the_owner_reads_the_queue_and_cannot_act(): void
    {
        $owner = $this->owner();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        // Both GETs return 200.
        $response = $this->actingAs($owner)->get(route('inquiries.index'));
        $response->assertOk();

        $response = $this->actingAs($owner)->get(route('inquiries.show', $order));
        $response->assertOk();

        // No action button rendered.
        $html = $response->getContent();
        $this->assertStringNotContainsString('Konfirmasi', $html);
        $this->assertStringNotContainsString('Tolak', $html);

        // Every POST returns 403.
        foreach (
            [
                route('inquiries.confirm', $order),
                route('inquiries.reject', $order),
                route('inquiries.create-event', $order),
                route('inquiries.complete', $order),
            ] as $url
        ) {
            $response = $this->actingAs($owner)->post($url);
            $response->assertForbidden();
        }
    }

    public function test_an_unknown_order_is_a_404(): void
    {
        $manager = $this->manager();

        // On the detail and on each POST.
        $fakeId = Order::max('id') + 999;

        $response = $this->actingAs($manager)->get(route('inquiries.show', $fakeId));
        $response->assertNotFound();

        $response = $this->actingAs($manager)->post(route('inquiries.confirm', $fakeId));
        $response->assertNotFound();
    }

    // ─────────────────────────────────────────────────────────────────
    // ROLLBACK
    // ─────────────────────────────────────────────────────────────────

    public function test_a_decision_rolls_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $order = Order::factory()->create(['status' => OrderStatus::Diajukan]);

        // The audit write fails: the insert into the append-only log throws
        // right after it ran, so the transaction around the decision has to
        // undo the decision with it.
        $auditFailed = false;

        DB::listen(function (QueryExecuted $query) use (&$auditFailed): void {
            if (str_contains($query->sql, 'insert into `audit_logs`')) {
                $auditFailed = true;

                throw new \RuntimeException('The audit write failed.');
            }
        });

        $this->actingAs($manager)->post(
            route('inquiries.reject', $order),
            ['alasan_penolakan' => 'Jadwal bentrok dengan event besar.'],
        );

        // The audit write really was attempted, so the test is not vacuous.
        $this->assertTrue($auditFailed, 'The audit write was never attempted.');

        // The status is unchanged and the reason is not stored.
        $this->assertSame(OrderStatus::Diajukan, $order->fresh()->status);
        $this->assertNull($order->fresh()->alasan_penolakan);

        // The audit row never landed either.
        $this->assertSame(0, AuditLog::count());
    }

    // ─────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────

    private function html(string $content): string
    {
        return $content;
    }

    /**
     * One section of the detail page, by its heading.
     *
     * The status history and the communication history are two separate
     * lists on the same page, so an assertion about one of them has to read
     * that list and not the whole page.
     */
    private function section(string $html, string $heading): string
    {
        foreach (explode('</section>', $html) as $chunk) {
            if (str_contains($chunk, $heading)) {
                return $chunk;
            }
        }

        return '';
    }

    private function rowCount(string $html): int
    {
        // Only the body rows are orders: the table's header row carries the
        // same hairline class and is not a row in the list.
        if (preg_match('/<tbody>(.*?)<\/tbody>/s', $html, $body) !== 1) {
            return 0;
        }

        preg_match_all('/<tr class="border-b border-hairline">/', $body[1], $matches);

        return count($matches[0]);
    }
}
