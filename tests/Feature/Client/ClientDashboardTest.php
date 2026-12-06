<?php

namespace Tests\Feature\Client;

use App\Budget\BudgetSummary;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pengeluaran;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The Client's own dashboard — the bookings and consultations the Client
 * submitted and the read-only budget summary of the events that belong to
 * them (concept/pages/client-dashboard.md).
 *
 * The page is read-only and scoped: every read carries `client_id =
 * auth()->id()` in the query, the budget figures come from Phase 4's
 * `App\Budget\BudgetSummary::ofEvent()` and the order lines are read-only. A
 * guest answers `401`, a signed-in account that is not a Client answers `403`.
 */
class ClientDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The roles the page refuses.
     *
     * The Web Manager is not here: it opens the screen in review mode
     * (tests/Feature/ReviewModeTest.php), never with the real rows.
     *
     * @var array<int, Role>
     */
    private const REFUSED_ROLES = [
        Role::Staff,
        Role::Manager,
        Role::Owner,
    ];

    /**
     * The signed-in Client.
     */
    private function client(): User
    {
        return User::factory()->create(['email' => 'client@tendaroder.test']);
    }

    /**
     * The other Client's rows: one order, an event with a budget line and an
     * expense — the data a flaw in the page would otherwise reveal on the
     * signed-in client's own page.
     *
     * @return array{id: int, order: Order, event: Event, budget: BudgetEvent, client: User}
     */
    private function anotherClientData(): array
    {
        $other = User::factory()->create([
            'email' => 'other@tendaroder.test',
        ]);

        $event = Event::factory()->create(['client_id' => $other->id]);

        $budget = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'jumlah' => 8_500_000,
        ]);

        return [
            'id' => $other->id,
            'order' => Order::factory()->create(['client_id' => $other->id]),
            'event' => $event,
            'budget' => $budget,
            'client' => $other,
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    // ACCESS

    public function test_the_client_sees_the_page_with_the_account_email(): void
    {
        $client = $this->client();

        $response = $this->actingAs($client)->get(route('client.dashboard'));

        $response->assertStatus(200);

        // The greeting names the account's name in the active language, with
        // the email as the secondary line.
        $response->assertSee('Halo, '.$client->nama);
        $response->assertSee('client@tendaroder.test');

        // The two section headings of the page, enforced in the active language.
        $response->assertSee('Pemesanan saya');
        $response->assertSee('Ringkasan anggaran');
    }

    public function test_an_unauthenticated_guest_gets_401(): void
    {
        // Not signed in at all: the door answers `401`, not a sign-in
        // redirect.
        $this->get(route('client.dashboard'))->assertStatus(401);
    }

    public function test_a_signed_in_non_client_gets_403(): void
    {
        foreach (self::REFUSED_ROLES as $role) {
            $user = User::factory()->create(['peran' => $role]);

            $this->actingAs($user)->get(route('client.dashboard'))
                ->assertStatus(403, 'A '.$role->value.' account may not open the Client dashboard.');
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // SCOPE

    public function test_the_page_lists_only_the_signed_in_client_data(): void
    {
        $client = $this->client();
        $another = $this->anotherClientData();

        Order::factory()->create([
            'client_id' => $client->id,
            'jenis' => OrderKind::Pemesanan,
            'status' => OrderStatus::Diajukan,
            'jenis_acara' => 'pernikahan_lamaran',
            'tanggal_acara' => '2026-12-25',
            'lokasi' => 'Bekasi',
        ]);

        $order = Order::query()->where('client_id', $client->id)->sole();

        $html = $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertStatus(200)
            ->getContent();

        // The signed-in client's order is on the page.
        $this->assertStringContainsString('#'.$order->id, $html,
            'The signed-in client\'s order was not rendered.');

        // And the other client's rows are absent, even when crafted to be
        // fetched: the order id, the order and the event, the client id.
        $this->assertStringNotContainsString('#'.$another['order']->id, $html,
            'A second client\'s order leaked into the page.');
        $this->assertStringNotContainsString($another['event']->nama_event, $html,
            'A second client\'s event leaked into the page.');
        $this->assertStringNotContainsString('#'.$another['client']->id, $html,
            'A second client\'s id leaked into the page.');

        // No crafted identifier from the request may pull the other client's
        // rows in: the page strips the request's own id before it reads.
        $this->actingAs($client)
            ->get(route('client.dashboard', ['client_id' => $another['client']->id]))
            ->assertStatus(200)
            ->assertDontSee('#'.$another['order']->id, false);
    }

    public function test_a_second_clients_figures_never_reach_the_page(): void
    {
        $client = $this->client();

        // The signed-in client's own event: Rp10.000.000 planned, Rp8.500.000
        // spent.
        $own = Event::factory()->create([
            'client_id' => $client->id,
            'nama_event' => 'Event Klien Utama',
        ]);

        $ownBudget = BudgetEvent::factory()->create([
            'event_id' => $own->id,
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $ownBudget->id,
            'jumlah' => 8_500_000,
        ]);

        // A second client's event, with figures that are nobody else's
        // business: a distinct plan, a distinct spend, and a name of its own.
        $other = User::factory()->create(['email' => 'second@tendaroder.test']);

        $theirEvent = Event::factory()->create([
            'client_id' => $other->id,
            'nama_event' => 'Event Klien Lain',
        ]);

        $theirBudget = BudgetEvent::factory()->create([
            'event_id' => $theirEvent->id,
            'anggaran' => 7_654_000,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $theirBudget->id,
            'jumlah' => 3_210_000,
        ]);

        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertStatus(200)->getContent();

        // The health strip counts the signed-in client's own rows only: the
        // plan, the spend and the remainder are theirs, never a sum that
        // quietly includes another client.
        $this->assertStringContainsString(Rupiah::format(10_000_000), $html);
        $this->assertStringContainsString(Rupiah::format(8_500_000), $html);
        $this->assertStringContainsString(Rupiah::format(1_500_000), $html);

        // The other client's name, plan, spend and the combined totals are
        // absent from every block of the page.
        $this->assertStringNotContainsString('Event Klien Lain', $html,
            'A second client\'s event name reached the page.');
        $this->assertStringNotContainsString(Rupiah::format(7_654_000), $html,
            'A second client\'s plan reached the page.');
        $this->assertStringNotContainsString(Rupiah::format(3_210_000), $html,
            'A second client\'s realisation reached the page.');
        $this->assertStringNotContainsString(Rupiah::format(10_000_000 + 7_654_000), $html,
            'A second client\'s plan was folded into the strip.');
        $this->assertStringNotContainsString(Rupiah::format(8_500_000 + 3_210_000), $html,
            'A second client\'s realisation was folded into the strip.');

        // And the tables and the chart carry one event each: the signed-in
        // client's.
        $table = $this->budgetTable($html);

        $this->assertSame(1, substr_count($table, '<th scope="row"'),
            'The budget table listed a second client\'s event.');
        $this->assertStringContainsString('Event Klien Utama', $table);
        $this->assertSame(1, substr_count($html, 'width: '),
            'The usage chart drew a bar for a second client\'s event.');
    }

    public function test_the_queries_are_scoped_to_the_signed_in_account(): void
    {
        $client = $this->client();
        $another = $this->anotherClientData();

        $scoped = 0;
        $unsafeBindings = 0;

        DB::listen(function (QueryExecuted $query) use (&$scoped, &$unsafeBindings, $client): void {
            if (! str_contains($query->sql, 'client_id')) {
                return;
            }

            $scoped++;

            // The request carries no client id: the only one any read may
            // own is the signed-in client's.
            if (! in_array($client->id, $query->bindings, true)) {
                $unsafeBindings++;
            }
        });

        $this->actingAs($client)->get(route('client.dashboard'));

        // The order list and the event register both carry `client_id = ?`,
        // the request's own id.
        $this->assertGreaterThanOrEqual(2, $scoped,
            'The page didn\'t read the orders and the events by client');

        $this->assertSame(0, $unsafeBindings,
            'A query read the other client\'s row');
    }

    // ─────────────────────────────────────────────────────────────────
    // THE ORDERS

    public function test_the_orders_table_lists_a_booking_and_a_consultation(): void
    {
        $client = $this->client();

        $booking = Order::factory()->booking()->create([
            'client_id' => $client->id,
            'jenis_acara' => 'pernikahan_lamaran',
            'tanggal_acara' => '2026-12-25',
            'lokasi' => 'Bekasi',
        ]);

        OrderItem::factory()->create([
            'order_id' => $booking->id,
            'nama_item' => 'Tenda Roeder Medium',
            'harga_contoh' => 500_000,
            'jumlah' => 2,
        ]);

        $consultation = Order::factory()->consultation()->create([
            'client_id' => $client->id,
            'topik' => 'Permintaan tenda untuk acara.',
        ]);

        $html = $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertStatus(200)
            ->getContent();

        // The booking: its status chip, the event type, the date and the
        // location of the event.
        $this->assertStringContainsString('#'.$booking->id, $html);
        $this->assertStringContainsString('Diajukan', $html);
        $this->assertStringContainsString('Pernikahan/Lamaran', $html);
        $this->assertStringContainsString('25 Desember 2026', $html);
        $this->assertStringContainsString('Bekasi', $html);

        // The requested items with their snapshot prices in the house money
        // form — read-only, in the order's own section.
        $this->assertStringContainsString('Tenda Roeder Medium', $html);
        $this->assertStringContainsString(Rupiah::format(500_000), $html);
        $this->assertStringContainsString('Rp1.000.000', $html);

        // And the consultation: its topic instead of the event type.
        $this->assertStringContainsString('#'.$consultation->id, $html);
        $this->assertStringContainsString('Permintaan tenda', $html);
    }

    public function test_the_page_does_not_render_a_form_or_a_hidden_control(): void
    {
        $client = $this->client();

        Order::factory()->create(['client_id' => $client->id]);

        $response = $this->actingAs($client)->get(route('client.dashboard'));

        $response->assertStatus(200);

        // No form but the sign-out: a disabled form is a lie, and the one
        // control a read-only screen keeps is the way out.
        $html = (string) $response->getContent();

        $this->assertSame(1, substr_count($html, '<form'), 'Only the sign-out form may appear.');
        $this->assertStringNotContainsString('<form', $this->withoutSignOut($html));
    }

    // ─────────────────────────────────────────────────────────────────
    // THE BUDGET SUMMARY

    public function test_the_budget_summary_draws_the_figures_from_budget_summary(): void
    {
        $client = $this->client();

        $event = Event::factory()->create([
            'client_id' => $client->id,
            'nama_event' => 'Seminar Teknologi',
        ]);

        $budget = BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'anggaran' => 10_000_000,
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => $budget->id,
            'jumlah' => 8_500_000,
        ]);

        // The spec's own example: Rp10.000.000 of budget, Rp8.500.000 of
        // realisation, 85%.
        $summary = BudgetSummary::ofEvent($event);

        $this->assertSame(10_000_000, $summary->anggaran);
        $this->assertSame(8_500_000, $summary->realisasi);
        $this->assertSame(1_500_000, $summary->sisa());

        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertStatus(200)->getContent();

        $this->assertStringContainsString(Rupiah::format($summary->anggaran), $html,
            'The total budget was not rendered.');
        $this->assertStringContainsString(Rupiah::format($summary->realisasi), $html,
            'The total realisation was not rendered.');
        $this->assertStringContainsString(Rupiah::format($summary->sisa()), $html,
            'The remaining was not rendered.');
        $this->assertStringContainsString(BudgetSummary::formatPercent($summary->usagePercentTenths()), $html,
            'The usage percentage was not rendered.');
        $this->assertStringContainsString('width: 85.00%', $html,
            'The usage chart did not follow the percentage.');
    }

    public function test_events_without_a_budget_plan_render_a_compact_empty_state(): void
    {
        $client = $this->client();

        Event::factory()->create([
            'client_id' => $client->id,
            'nama_event' => 'Acara Tanpa Anggaran',
        ]);

        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertStatus(200)->getContent();

        $this->assertStringContainsString('Belum ada rencana anggaran untuk event ini.', $html,
            'A no-budget event should render the compact empty state.');

        // The event carries no plan, so its row states the empty mark in every
        // money column — a zero-filled row would read as a real figure.
        $table = $this->budgetTable($html);

        $this->assertStringContainsString('Acara Tanpa Anggaran', $table);
        $this->assertStringContainsString('Belum ada rencana', $table);
        $this->assertStringNotContainsString('Rp0', $table,
            'A no-budget event must not render a zero-filled budget row.');
    }

    public function test_the_budget_trailer_follows_the_specification_example(): void
    {
        $client = $this->client();

        // Rp10.000.000 of budget, Rp8.500.000 of realisation: the standard
        // example of the introduction's budget.
        $event = Event::factory()->create(['client_id' => $client->id, 'nama_event' => 'Seminar Teknologi']);

        BudgetEvent::factory()->create([
            'event_id' => $event->id,
            'anggaran' => 10_000_000,
            'kategori_biaya' => 'Penyewaan Tenda',
        ]);

        Pengeluaran::factory()->create([
            'budget_event_id' => BudgetEvent::first()->id,
            'jumlah' => 8_500_000,
            'keterangan' => 'Realisasi',
        ]);

        $summary = BudgetSummary::ofEvent($event);

        $this->assertSame(85, intdiv($summary->usagePercentTenths(), 10),
            'The budget is the specification\'s 85%.');
    }

    public function test_an_event_without_a_budget_line_reports_zeros(): void
    {
        $client = $this->client();

        $event = Event::factory()->create(['client_id' => $client->id]);

        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertStatus(200)->getContent();

        // An event without a plan renders the compact empty state instead of
        // a zero-filled row, and its row carries the empty mark rather than a
        // zero that would read as a figure.
        $this->assertStringContainsString('Belum ada rencana anggaran untuk event ini.', $html);

        $table = $this->budgetTable($html);

        $this->assertStringContainsString(BudgetSummary::formatPercent(null), $table,
            'An event without a plan carries no percentage.');
        $this->assertStringNotContainsString(Rupiah::format(0), $table,
            'An event without a plan renders a zero-filled row.');
    }

    public function test_an_event_without_any_client_id_is_not_on_the_page(): void
    {
        $client = $this->client();

        $event = Event::factory()->create(['nama_event' => 'Events Without Clients']);

        $html = $this->actingAs($client)->get(route('client.dashboard'))->assertStatus(200)->getContent();

        $this->assertStringNotContainsString($event->nama_event, $html,
            'An event without a client id lands on the page.');
    }

    // ─────────────────────────────────────────────────────────────────
    // READ-ONLY

    public function test_the_client_dashboard_has_no_write_route(): void
    {
        $methods = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if ($uri === 'client' || str_starts_with($uri, 'client/')) {
                $methods = array_merge($methods, $route->methods());
            }
        }

        $this->assertTrue(in_array('GET', $methods, true), 'The /client route is not a GET route.');
        $this->assertFalse(in_array('POST', $methods, true), 'A POST route exists under /client.');
    }

    public function test_post_to_the_client_dashboard_returns_405(): void
    {
        $client = $this->client();

        // A POST never touches the controller: a write through it answers
        // 405, never a changed figure.
        $response = $this->post(route('client.dashboard'), ['nama_event' => 'An event.']);

        $response->assertStatus(405);
    }

    // ─────────────────────────────────────────────────────────────────
    // EMPTY STATES

    public function test_the_orders_section_names_the_booking_empty_state(): void
    {
        $client = $this->client();

        $response = $this->actingAs($client)->get(route('client.dashboard'));

        $response->assertStatus(200);

        $html = $response->getContent();

        // The order list names itself empty and the way back.
        $this->assertStringContainsString('Belum ada pemesanan.', $html,
            'The order list has no empty state.');
        $this->assertStringContainsString('pesan di sini', $html,
            'The order list empty state has no "pesan di sini" call.');

        // The call carries the booking route, not a placeholder.
        $this->assertStringContainsString(route('booking'), $html,
            'The order list empty state does not link to /booking.');
    }

    public function test_the_budget_section_names_the_booking_empty_state(): void
    {
        $client = $this->client();

        $response = $this->actingAs($client)->get(route('client.dashboard'));

        $response->assertStatus(200);

        $html = $response->getContent();

        // The budget register names itself empty and the way back.
        $this->assertStringContainsString('Belum ada anggaran.', $html,
            'The budget section has no empty state.');
        $this->assertStringContainsString('pesan di sini', $html,
            'The budget section empty state has no "pesan di sini" call.');

        $this->assertStringContainsString(route('booking'), $html,
            'The budget section empty state does not link to /booking.');
    }

    /**
     * The per-event budget table's own markup: the chart's fallback, and the
     * one place a per-event figure is asserted.
     */
    private function budgetTable(string $html): string
    {
        preg_match('/<table id="anggaran-event".*?<\/table>/s', $html, $matches);

        return $matches[0] ?? '';
    }
}
