<?php

namespace Tests\Feature\Event;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\KebutuhanEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use RuntimeException;
use Tests\TestCase;

/**
 * The Kebutuhan tab's write path — add, edit and delete, and the audit row
 * every mutation writes (concept/05-event-management.md:60-61,
 * concept/pages/event-management.md:28-29).
 *
 * The closed audit vocabulary has no `kebutuhan` entity, so every need row is
 * recorded on the `event` entity with the event's id, and the payload names
 * the need. A need is a resource of exactly one event: a crafted URL pairing
 * it with another event is a 404. Every mutation and its audit row commit
 * together, and a read-only account gets 403 on every route.
 */
class KebutuhanTest extends TestCase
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

    public function test_a_need_can_be_added(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $response = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ]);

        // Back to the tab that shows the row just added.
        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']));
        $response->assertSessionHasNoErrors();

        $need = KebutuhanEvent::query()->sole();

        $this->assertSame($event->id, $need->event_id, 'The need was not attached to its event.');
        $this->assertSame('Kursi lipat', $need->nama_kebutuhan);
        $this->assertSame(200, $need->jumlah);
        $this->assertSame(50000, $need->harga);

        // The closed vocabulary has no `kebutuhan` entity: the row is `buat`
        // on `event`, keyed by the event's id, with the need in the payload.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(Role::Manager, $log->actor_role);
        $this->assertSame('buat', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);
        $this->assertNull($log->before_value, 'A creation row carries no before state.');
        $this->assertSame([
            'id_kebutuhan' => $need->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ], $log->after_value);
    }

    public function test_the_need_name_is_required(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $response = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => '',
            'jumlah' => 10,
            'harga' => 1000,
        ]);

        $response->assertRedirect(route('events.kebutuhan.create', $event));
        $response->assertSessionHasErrors(['nama_kebutuhan' => 'Nama kebutuhan wajib diisi']);

        // A refused submission writes neither the need nor an audit row.
        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The refusal is shown inline, in both languages, and the form keeps
        // what the visitor typed.
        $page = $this->withSessionCookie()->get(route('events.kebutuhan.create', $event));

        $page->assertOk();
        $page->assertSeeInOrder([
            'Nama kebutuhan wajib diisi',
            'The need name is required',
        ]);

        $html = $this->html($page->getContent());

        $this->assertTrue(str_contains($html, 'value="10"'), 'The failed submission lost the typed quantity.');
        $this->assertTrue(str_contains($html, 'value="1000"'), 'The failed submission lost the typed price.');
    }

    public function test_the_quantity_must_be_a_positive_integer(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        // The unsigned column would store a zero, so the request is where the
        // positive-quantity ruling is enforced: 0 and -1 are both refused.
        foreach ([0, -1] as $quantity) {
            $response = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
                'nama_kebutuhan' => 'Kursi lipat',
                'jumlah' => $quantity,
                'harga' => 50000,
            ]);

            $response->assertRedirect(route('events.kebutuhan.create', $event));
            $response->assertSessionHasErrors(['jumlah' => 'Jumlah minimal 1']);
        }

        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_quantity_above_the_column_maximum_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        // One above the unsigned integer column's maximum (4 294 967 295).
        // Without the cap this passes validation and fails at MariaDB as a
        // 500; the request must refuse it as a field error instead.
        $response = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 4_294_967_296,
            'harga' => 50000,
        ]);

        $response->assertRedirect(route('events.kebutuhan.create', $event));
        $response->assertSessionHasErrors(['jumlah' => 'Jumlah maksimal 4.294.967.295']);

        // A refused submission writes neither the need nor an audit row.
        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_price_must_be_a_whole_rupiah_amount(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        // A decimal is not a whole rupiah amount.
        $refused = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 10,
            'harga' => '10000.50',
        ]);

        $refused->assertRedirect(route('events.kebutuhan.create', $event));
        $refused->assertSessionHasErrors(['harga' => 'Harga harus berupa angka rupiah bulat']);

        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // Zero is legitimate — a donated item costs nothing.
        $accepted = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi donasi',
            'jumlah' => 1,
            'harga' => 0,
        ]);

        $accepted->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']));
        $accepted->assertSessionHasNoErrors();

        $need = KebutuhanEvent::query()->sole();

        $this->assertSame(0, $need->harga, 'A donated item at zero rupiah was refused.');
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_a_negative_price_is_refused(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        // `min:0` is a ruled boundary: a donated item is legitimate at zero, a
        // negative price is not a price at all.
        $response = $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 10,
            'harga' => -1,
        ]);

        $response->assertRedirect(route('events.kebutuhan.create', $event));
        $response->assertSessionHasErrors(['harga' => 'Harga tidak boleh negatif']);

        // A refused submission writes neither the need nor an audit row.
        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);

        // The refusal is shown inline, in both languages.
        $page = $this->withSessionCookie()->get(route('events.kebutuhan.create', $event));

        $page->assertOk();
        $page->assertSeeInOrder([
            'Harga tidak boleh negatif',
            'The price may not be negative',
        ]);
    }

    public function test_a_need_can_be_edited(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ]);

        $response = $this->actingAs($manager)->post(route('events.kebutuhan.update', [$event, $need]), [
            'nama_kebutuhan' => 'Kursi lipat premium',
            'jumlah' => 250,
            'harga' => 75000,
        ]);

        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']));
        $response->assertSessionHasNoErrors();

        $need->refresh();

        $this->assertSame('Kursi lipat premium', $need->nama_kebutuhan);
        $this->assertSame(250, $need->jumlah);
        $this->assertSame(75000, $need->harga);
        $this->assertSame($event->id, $need->event_id, 'The edit moved the need to another event.');

        // The row carries the real before state and the applied after state.
        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame('ubah', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);
        $this->assertSame([
            'id_kebutuhan' => $need->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ], $log->before_value);
        $this->assertSame([
            'id_kebutuhan' => $need->id,
            'nama_kebutuhan' => 'Kursi lipat premium',
            'jumlah' => 250,
            'harga' => 75000,
        ], $log->after_value);
    }

    public function test_a_need_can_be_deleted(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ]);

        $response = $this->actingAs($manager)->post(route('events.kebutuhan.destroy', [$event, $need]));

        $response->assertRedirect(route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']));

        // The row is soft-deleted, not destroyed: the audit trail keeps its
        // referent.
        $this->assertNull(KebutuhanEvent::query()->find($need->id), 'The deleted need is still visible.');

        $trashed = KebutuhanEvent::withTrashed()->find($need->id);

        $this->assertNotNull($trashed, 'The need row was destroyed instead of soft-deleted.');
        $this->assertNotNull($trashed->deleted_at, 'The need row carries no deletion time.');

        // And the tab no longer renders it.
        $html = $this->html($this->actingAs($manager)->get(route('events.show', $event))->getContent());

        $this->assertFalse(str_contains($html, 'Kursi lipat'), 'The deleted need is still rendered on the tab.');

        $log = AuditLog::query()->sole();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame('hapus', $log->action);
        $this->assertSame('event', $log->entity);
        $this->assertSame($event->id, $log->entity_id);
        $this->assertSame([
            'id_kebutuhan' => $need->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ], $log->before_value);
        $this->assertNull($log->after_value, 'A deletion row carries an after state.');
    }

    public function test_a_read_only_role_cannot_mutate_the_needs(): void
    {
        $owner = User::factory()->create(['peran' => Role::Owner]);
        $event = $this->event();

        $need = KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ]);

        // The Owner reviews and tracks: it reaches no need screen and no need
        // POST. The hidden control is never the authority.
        $this->actingAs($owner)->get(route('events.kebutuhan.create', $event))->assertForbidden();
        $this->actingAs($owner)->get(route('events.kebutuhan.edit', [$event, $need]))->assertForbidden();

        $this->actingAs($owner)->post(route('events.kebutuhan.store', $event), [
            'nama_kebutuhan' => 'Kursi palsu',
            'jumlah' => 1,
            'harga' => 1,
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('events.kebutuhan.update', [$event, $need]), [
            'nama_kebutuhan' => 'Kursi palsu',
            'jumlah' => 1,
            'harga' => 1,
        ])->assertForbidden();

        $this->actingAs($owner)->post(route('events.kebutuhan.destroy', [$event, $need]))->assertForbidden();

        // Nothing changed, nothing was created and nothing was audited.
        $need->refresh();

        $this->assertSame('Kursi lipat', $need->nama_kebutuhan);
        $this->assertSame(200, $need->jumlah);
        $this->assertSame(50000, $need->harga);
        $this->assertNull($need->deleted_at, 'A forged request deleted the need.');
        $this->assertDatabaseCount('kebutuhan_events', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_need_from_another_event_cannot_be_edited_or_deleted(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $otherEvent = Event::factory()->create(['nama_event' => 'Pameran Produk']);

        $foreignNeed = KebutuhanEvent::factory()->create([
            'event_id' => $otherEvent->id,
            'nama_kebutuhan' => 'Kursi Event Lain',
            'jumlah' => 10,
            'harga' => 1000,
        ]);

        // The crafted URL pairs this event with a need that belongs to
        // another: the resource does not exist inside this parent, so every
        // route answers 404 rather than touching the wrong row.
        $this->actingAs($manager)
            ->get(route('events.kebutuhan.edit', [$event, $foreignNeed]))
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('events.kebutuhan.update', [$event, $foreignNeed]), [
                'nama_kebutuhan' => 'Dibajak',
                'jumlah' => 1,
                'harga' => 1,
            ])
            ->assertNotFound();

        $this->actingAs($manager)
            ->post(route('events.kebutuhan.destroy', [$event, $foreignNeed]))
            ->assertNotFound();

        // The other event's need is untouched.
        $foreignNeed->refresh();

        $this->assertSame('Kursi Event Lain', $foreignNeed->nama_kebutuhan, 'The crafted URL edited another event\'s need.');
        $this->assertSame(10, $foreignNeed->jumlah);
        $this->assertSame(1000, $foreignNeed->harga);
        $this->assertSame($otherEvent->id, $foreignNeed->event_id);
        $this->assertNull($foreignNeed->deleted_at, 'The crafted URL deleted another event\'s need.');
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_need_change_is_rolled_back_when_the_audit_write_fails(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $eventName = 'eloquent.creating: '.AuditLog::class;

        // The audit insert fails after the need row has been written.
        AuditLog::creating(function () {
            throw new RuntimeException('The audit write fails.');
        });

        try {
            $this->withoutExceptionHandling();

            $this->actingAs($manager)->post(route('events.kebutuhan.store', $event), [
                'nama_kebutuhan' => 'Kursi lipat',
                'jumlah' => 200,
                'harga' => 50000,
            ]);

            $this->fail('The audit failure was swallowed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('The audit write fails.', $exception->getMessage());
        } finally {
            EventFacade::forget($eventName);
        }

        // The need and its audit row commit together or not at all.
        $this->assertDatabaseCount('kebutuhan_events', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_the_need_total_is_shown(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        KebutuhanEvent::factory()->create([
            'event_id' => $event->id,
            'nama_kebutuhan' => 'Kursi lipat',
            'jumlah' => 200,
            'harga' => 50000,
        ]);

        $response = $this->actingAs($manager)->get(route('events.show', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The unit price and the line total in the specification's format.
        $this->assertStringContainsString('Rp50.000', $html, 'The tab does not render the unit price in the rupiah format.');
        $this->assertStringContainsString('Rp10.000.000', $html, 'The tab does not render the line total in the rupiah format.');

        // Figures right-aligned and tabular, the locked register rule.
        $this->assertMatchesRegularExpression(
            '/<td class="[^"]*text-right[^"]*tabular-nums">\s*Rp10\.000\.000\s*<\/td>/',
            $html,
            'The total cell is not right-aligned and tabular.',
        );
        $this->assertMatchesRegularExpression(
            '/<td class="[^"]*text-right[^"]*tabular-nums">\s*Rp50\.000\s*<\/td>/',
            $html,
            'The price cell is not right-aligned and tabular.',
        );
    }

    public function test_the_need_form_names_its_mode_and_cancels_back_to_the_tab(): void
    {
        $manager = $this->manager();
        $event = $this->event();

        $response = $this->actingAs($manager)->get(route('events.kebutuhan.create', $event));

        $response->assertOk();

        $html = $this->html($response->getContent());

        // The heading pair, isolated to the page's header element: a page-wide
        // check could be satisfied by the field copy or the cancel line.
        $this->assertSame(
            1,
            preg_match('/<header.*?<\/header>/s', $html, $matches),
            'The need form has no header element.',
        );

        $header = $matches[0];

        $this->assertStringContainsString('Tambah Kebutuhan', $header, 'The create form does not name its mode in Indonesian.');

        // The cancel link returns to the event's Kebutuhan tab, not to the
        // register and not to the event's first tab.
        $this->assertStringContainsString(
            'href="'.route('events.show', ['event' => $event->id, 'tab' => 'kebutuhan']).'"',
            $html,
            'The form does not link back to the event\'s Kebutuhan tab.',
        );

        // And the element carrying that link is the cancel action.
        $cancel = substr($html, (int) strpos($html, '</form>'));

        $this->assertStringContainsString('Batal', $cancel, 'The cancel action is not labelled Batal.');
    }

    /**
     * A Manager — the role that holds every operational module and so the
     * baseline actor for the write path.
     */
    private function manager(): User
    {
        return User::factory()->create(['peran' => Role::Manager]);
    }

    /**
     * The event the needs hang off, with the specification's own facts.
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
     * The response body with its whitespace collapsed, so a multi-line
     * attribute list can be asserted as one string.
     */
    private function html(string $content): string
    {
        return (string) preg_replace('/\s+/', ' ', $content);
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
