<?php

namespace App\Http\Controllers\Client;

use App\Budget\BudgetSummary;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Support\ReviewMode;
use App\Support\Rupiah;
use App\Support\Tanggal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The Client's dashboard — the orders they submitted and the budget health of
 * the events that belong to them (concept/pages/client-dashboard.md,
 * docs/dashboard-options-2026-11-08.md Option B).
 *
 * Read-only: the controller writes nothing, and the route carries a single
 * GET, so the screen renders no form and never accepts a write. Every read
 * carries `client_id = auth()->id()` in the query, never in the view —
 * scoping is the query, not the blade. The client-scoped events are read once
 * and every figure of the page — the health strip, the usage chart, the
 * events table — is a fold of that one list, so a second client's row can
 * never reach a figure, let alone a sentence.
 *
 * The budget figures come from the one home Phase 4 owns —
 * `App\Budget\BudgetSummary::ofEvent()` — and the money and the percentage
 * render through the one formatter each. The dates render through
 * `App\Support\Tanggal::panjang()`.
 *
 * The door is in the controller, not the route: the route is deliberately
 * open, as the booking route is, and the gate answers `401` to a guest and
 * `403` to a signed-in account that is not a Client.
 *
 * The Web Manager is the one other reader, and it reads the page in review
 * mode (`App\Support\ReviewMode`): a deterministic representative client —
 * the lowest id — rendered with every name and money amount redacted, never
 * the signed-in account's own rows (it has none).
 */
class ClientDashboardController
{
    /**
     * The orders' page size (the house standard).
     */
    private const PER_PAGE = 25;

    /**
     * The page's bilingual copy: one map, one key per unit, Indonesian first
     * and English beneath. The view reads the line it needs and never
     * compares a message string.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Dashboard Client', 'en' => 'Client dashboard'],
        'greeting' => ['id' => 'Halo, ', 'en' => 'Hello, '],
        // The health strip.
        'health' => ['id' => 'Kesehatan anggaran', 'en' => 'Budget health'],
        'kpiEvents' => ['id' => 'Jumlah event', 'en' => 'Event count'],
        'kpiAnggaran' => ['id' => 'Total anggaran', 'en' => 'Total budget'],
        'kpiRealisasi' => ['id' => 'Total realisasi', 'en' => 'Total realisation'],
        'kpiSisa' => ['id' => 'Sisa', 'en' => 'Remaining'],
        'kpiNoPlan' => ['id' => 'Tanpa rencana anggaran', 'en' => 'Without a budget plan'],
        // The usage chart.
        'usage' => ['id' => 'Pemakaian anggaran per event', 'en' => 'Budget usage per event'],
        'usageNote' => [
            'id' => 'Batang menunjukkan persentase rencana yang terpakai pada sumbu 0–100%. Batang di atas 100% berhenti di garis batas dan ditandai “Melebihi” — nilainya ditulis, bukan dipotong diam-diam. Event tanpa rencana diberi baris bertanda, bukan 0%.',
            'en' => 'The bars show the share of the plan used on a 0–100% axis. A bar past 100% stops at the limit and is marked “Over” — its number is printed, not silently cut. An event without a plan gets a marked row, never 0%.',
        ],
        'noPlan' => ['id' => 'Belum ada rencana', 'en' => 'No plan yet'],
        'noPlanEvent' => [
            'id' => 'Belum ada rencana anggaran untuk event ini.',
            'en' => 'No budget plan yet for this event.',
        ],
        'over' => ['id' => 'Melebihi', 'en' => 'Over'],
        'chartFallback' => ['id' => 'Tabel anggaran per event', 'en' => 'Budget per event table'],
        // The orders.
        'orders' => ['id' => 'Pemesanan saya', 'en' => 'My orders'],
        'ordersLabel' => ['id' => 'Daftar pemesanan', 'en' => 'Order list'],
        'colId' => ['id' => 'ID', 'en' => 'ID'],
        'colOrderName' => ['id' => 'Nama event / jenis', 'en' => 'Event name / type'],
        'colSubmitted' => ['id' => 'Tanggal diajukan', 'en' => 'Submitted date'],
        'colEventDate' => ['id' => 'Tanggal acara', 'en' => 'Event date'],
        'colLocation' => ['id' => 'Lokasi', 'en' => 'Location'],
        'colStatus' => ['id' => 'Status', 'en' => 'Status'],
        'colEstimate' => ['id' => 'Estimasi', 'en' => 'Estimate'],
        'itemsLabel' => ['id' => 'Rincian permintaan', 'en' => 'Requested items'],
        'colItemName' => ['id' => 'Nama', 'en' => 'Name'],
        'colTier' => ['id' => 'Tier', 'en' => 'Tier'],
        'colQuantity' => ['id' => 'Jumlah', 'en' => 'Quantity'],
        'colSamplePrice' => ['id' => 'Harga Contoh', 'en' => 'Example price'],
        'colTotal' => ['id' => 'Total', 'en' => 'Total'],
        'noOrders' => ['id' => 'Belum ada pemesanan.', 'en' => 'No orders yet.'],
        'orderHere' => ['id' => 'pesan di sini', 'en' => 'order here'],
        // The pagination.
        'pagination' => ['id' => 'Navigasi halaman', 'en' => 'Pagination'],
        'previous' => ['id' => 'Sebelumnya', 'en' => 'Previous'],
        'next' => ['id' => 'Berikutnya', 'en' => 'Next'],
        'pageLine' => ['id' => 'Halaman :current dari :last', 'en' => 'Page :current of :last'],
        // The event budgets table — also the usage chart's data fallback.
        'budgets' => ['id' => 'Ringkasan anggaran', 'en' => 'Budget summary'],
        'budgetsLabel' => ['id' => 'Rencana dan realisasi per event', 'en' => 'Plan and realisation per event'],
        'colEvent' => ['id' => 'Event', 'en' => 'Event'],
        'colAnggaran' => ['id' => 'Anggaran', 'en' => 'Budget'],
        'colRealisasi' => ['id' => 'Realisasi', 'en' => 'Realisation'],
        'colSisa' => ['id' => 'Sisa', 'en' => 'Remaining'],
        'colPercent' => ['id' => 'Persentase', 'en' => 'Percentage'],
        'noBudgets' => ['id' => 'Belum ada anggaran.', 'en' => 'No budgets yet.'],
        // The one empty cell, and the sign-out's companion.
        'empty' => ['id' => '—', 'en' => '—'],
        // The review-mode banner: Indonesian first, English beneath.
        'reviewBanner' => [
            'id' => 'Mode tinjauan — data disamarkan untuk analisis UI/UX.',
            'en' => 'Review mode — data is redacted for UI/UX analysis.',
        ],
    ];

    /**
     * The Client's dashboard.
     *
     * A guest answers `401`, not a sign-in redirect: the page is armed with
     * the gate itself, so the door is the door, however it is reached.
     */
    public function index(): View
    {
        if (auth()->guest()) {
            abort(401);
        }

        $account = auth()->user();
        $review = ReviewMode::for($account);

        if ($account->role() !== Role::Client && $review === null) {
            // A signed-in account that is not a Client gets 403: a role check
            // is the one thing the specification asks for here. The Web
            // Manager is the one other role, and it reads the page only in
            // review mode.
            abort(403);
        }

        // Review mode renders a deterministic representative client — the
        // lowest id — and never "the signed-in user's" rows: a Web Manager has
        // none. With no client on the register the page renders its empty
        // state, because `0` is no client's id.
        $subject = $review !== null
            ? User::query()->where('peran', Role::Client->value)->orderBy('id')->first()
            : $account;

        $clientId = $subject?->id ?? 0;

        // Every read carries `client_id = ?`: the orders the client submitted,
        // and the events the page may show. The request carries no id of its
        // own, so no crafted query string can widen either read.
        $orders = Order::query()
            ->where('client_id', $clientId)
            ->with(['items', 'event'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $events = Event::query()
            ->where('client_id', $clientId)
            ->orderByDesc('tanggal_event')
            ->orderByDesc('id')
            ->get();

        if ($review !== null) {
            $this->redactForReview($review, $events, $orders);
        }

        // One summary per event, computed once — the view never adds money by
        // hand. Every figure below is a fold of this one list, so they cannot
        // disagree with each other or reach a row of another client.
        $eventSummaries = $events->mapWithKeys(
            static fn (Event $event): array => [$event->id => BudgetSummary::ofEvent($event)],
        );

        return view('client.dashboard', [
            // The greeting carries the account's own email — the reader's, not
            // the representative client's.
            'email' => $account->email,
            'copy' => self::COPY,
            'review' => $review !== null,
            'orders' => $orders,
            'events' => $events,
            'eventSummaries' => $eventSummaries,

            // The health strip and the two tables: computed here, once.
            'health' => $this->health($events, $eventSummaries),
            'usage' => $this->usage($events, $eventSummaries),
            'noPlan' => $this->noPlan($events, $eventSummaries),
            'eventRows' => $this->eventRows($events, $eventSummaries),

            // The one formatters of the project, one for the money, one for the
            // percentage and one for the dates: the view never formats a figure
            // or a date by hand. Review mode hands over the masked money call,
            // so no real amount can be printed from this page — not in the
            // text, not in an aria-label, not in a table caption.
            'rupiah' => $review !== null
                ? static fn (?int $amount): string => ReviewMode::money($amount)
                : static fn (int $amount): string => Rupiah::format($amount),
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'tanggal' => static fn (mixed $tanggal): string => Tanggal::panjang($tanggal),
        ]);
    }

    /**
     * Replace every name and free-text string the page would print with a
     * deterministic label, on the very rows the view is about to receive.
     *
     * The registry lives in the one `ReviewMode` instance, so the event that is
     * `Event A` in the usage chart is `Event A` in the budget table beneath it.
     * The amounts are left alone: the figures print through the masked
     * `rupiah` formatter, and the percentages keep the chart's shape.
     *
     * @param  Collection<int, Event>  $events
     * @param  LengthAwarePaginator<int, Order>  $orders
     */
    private function redactForReview(ReviewMode $review, Collection $events, LengthAwarePaginator $orders): void
    {
        foreach ($events as $event) {
            $event->setAttribute('nama_event', $review->labelFor('Event', (string) $event->nama_event));
        }

        foreach ($orders as $order) {
            if ($order->event !== null) {
                $order->event->setAttribute(
                    'nama_event',
                    $review->labelFor('Event', (string) $order->event->nama_event),
                );
            }

            // The consultation's free topic, and the requested items' snapshot
            // names: both are text a person typed, so both are labels here.
            if ($order->topik !== null) {
                $order->setAttribute('topik', $review->labelFor('Topik', (string) $order->topik));
            }

            foreach ($order->items as $item) {
                $item->setAttribute('nama_item', $review->labelFor('Item', (string) $item->nama_item));
            }
        }
    }

    /**
     * The five figures of the health strip: the events the client owns, the
     * plan they carry, what has been spent of it, what is left, and how many
     * of the events have no plan at all.
     *
     * `sisa` is the sum of the events' own remainders — the same subtraction
     * `BudgetSummary::sisa()` performs, applied to the client's own rows.
     *
     * @param  Collection<int, Event>  $events
     * @param  Collection<int, BudgetSummary>  $summaries
     * @return array{events: int, anggaran: int, realisasi: int, sisa: int, noPlan: int}
     */
    private function health(Collection $events, Collection $summaries): array
    {
        $anggaran = 0;
        $realisasi = 0;
        $noPlan = 0;

        foreach ($events as $event) {
            $summary = $summaries[$event->id];

            $anggaran += $summary->anggaran;
            $realisasi += $summary->realisasi;

            if ($summary->anggaran === 0) {
                $noPlan++;
            }
        }

        return [
            'events' => $events->count(),
            'anggaran' => $anggaran,
            'realisasi' => $realisasi,
            'sisa' => $anggaran - $realisasi,
            'noPlan' => $noPlan,
        ];
    }

    /**
     * The usage chart's rows: one bar per event that carries a plan.
     *
     * `percent` is the tenths-precision usage divided by ten, so the bar keeps
     * the exact figure the table prints; the component clamps the length at
     * the 0–100 frame while `value` keeps the real number, so an over-100%
     * event is marked rather than silently cut. `value` is the percentage as
     * a whole number because the axis is a percentage axis, not a money axis —
     * the money lives in the table beside it.
     *
     * An event with no plan is *not* a row here: a 0% bar would be a claim the
     * data does not make. It goes to `noPlan()` instead.
     *
     * @param  Collection<int, Event>  $events
     * @param  Collection<int, BudgetSummary>  $summaries
     * @return list<array{label: string, value: int, percent: float, over: bool, tone: string}>
     */
    private function usage(Collection $events, Collection $summaries): array
    {
        $rows = [];

        foreach ($events as $event) {
            $summary = $summaries[$event->id];
            $tenths = $summary->usagePercentTenths();

            if ($tenths === null) {
                continue;
            }

            $over = $summary->realisasi > $summary->anggaran;

            $rows[] = [
                'label' => $event->nama_event,
                'value' => (int) round($tenths / 10),
                'percent' => $tenths / 10,
                'over' => $over,
                'tone' => 'ink',
            ];
        }

        return $rows;
    }

    /**
     * The events without a plan, by name: the rows the chart carries as the
     * "Belum ada rencana" state rather than as a bar.
     *
     * @param  Collection<int, Event>  $events
     * @param  Collection<int, BudgetSummary>  $summaries
     * @return list<string>
     */
    private function noPlan(Collection $events, Collection $summaries): array
    {
        $names = [];

        foreach ($events as $event) {
            if ($summaries[$event->id]->anggaran === 0) {
                $names[] = (string) $event->nama_event;
            }
        }

        return $names;
    }

    /**
     * The per-event ledger of the table beneath the chart — the chart's own
     * data fallback: one row per event with its plan, its realisation, its
     * remainder and its percentage.
     *
     * A `null` cell is "there is no plan to state": the view prints the empty
     * mark, never a zero-filled figure that would read as a real one.
     *
     * @param  Collection<int, Event>  $events
     * @param  Collection<int, BudgetSummary>  $summaries
     * @return list<array{name: string, anggaran: int|null, realisasi: int|null, sisa: int|null, percent: string|null, over: bool}>
     */
    private function eventRows(Collection $events, Collection $summaries): array
    {
        $rows = [];

        foreach ($events as $event) {
            $summary = $summaries[$event->id];
            $planned = $summary->anggaran > 0;

            $rows[] = [
                'name' => (string) $event->nama_event,
                'anggaran' => $planned ? $summary->anggaran : null,
                'realisasi' => $planned || $summary->realisasi > 0 ? $summary->realisasi : null,
                'sisa' => $planned ? $summary->sisa() : null,
                'percent' => $planned ? BudgetSummary::formatPercent($summary->usagePercentTenths()) : null,
                'over' => $planned && $summary->realisasi > $summary->anggaran,
            ];
        }

        return $rows;
    }
}
