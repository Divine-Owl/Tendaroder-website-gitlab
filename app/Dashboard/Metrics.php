<?php

namespace App\Dashboard;

use App\Budget\BudgetSummary;
use App\Content\ContentList;
use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\EventVendorStatus;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\Pengeluaran;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The one home of the four dashboards' aggregates.
 *
 * The staff `/dashboard`, the client `/client`, the owner `/owner` and the web
 * manager `/admin` rewrite all draw the same few figures. If each screen
 * counted for itself they would drift — a rejected budget line counted as plan
 * on one card and not on another, a twelve-month window starting one month
 * apart. So every figure has exactly one implementation here, and the screens
 * consume it and nothing else.
 *
 * **Request-memoised.** Each figure is computed at most once per request and
 * then handed to every caller: the four screens, and the sub-blocks inside
 * them, cannot disagree because they are not counting twice. `reset()` clears
 * the memo — the tests are the only caller that needs it, because a test may
 * write rows between two reads inside one process.
 *
 * **Numbers only.** This class never returns a word, a formatted amount or a
 * label: the bilingual copy and `Rupiah` live with the screens. A `null`
 * percentage means "there is no plan to divide by", which is a different fact
 * from `0` — never flatten one into the other (see `budgetByEvent()`).
 *
 * **Rejected money is never plan.** `BudgetEventStatus::Ditolak` is the
 * refusal of a line, so the line stays outside every aggregate that measures
 * the plan; `BudgetSummary::ofQuery()` owns that rule for the totals and the
 * private helpers below apply the same rule to the breakdowns
 * (concept/07-budgeting.md:94-115).
 */
final class Metrics
{
    /**
     * The request's computed figures, keyed by their method.
     *
     * @var array<string, mixed>
     */
    private static array $memo = [];

    /**
     * Uninstantiable: the figures are static, the memo is the object.
     */
    private function __construct() {}

    /**
     * The event register counted per status, zero-filled from
     * `EventStatus::cases()` so a status nobody holds still has its row.
     *
     * The keys are the stored values (`Direncanakan`, `Dalam Persiapan`, …),
     * in the enum's own order — the order the workflow runs in.
     *
     * @return array<string, int>
     */
    public static function eventStatusCounts(): array
    {
        return self::memo(__FUNCTION__, function (): array {
            $counts = [];

            foreach (EventStatus::cases() as $status) {
                $counts[$status->value] = 0;
            }

            $rows = Event::query()
                ->toBase()
                ->selectRaw('status_event, count(*) as total')
                ->groupBy('status_event')
                ->pluck('total', 'status_event');

            foreach ($rows as $status => $total) {
                // A stored value the enum no longer knows is not a new row:
                // the vocabulary is closed, so it stays uncounted.
                if (array_key_exists($status, $counts)) {
                    $counts[$status] = (int) $total;
                }
            }

            return $counts;
        });
    }

    /**
     * The whole budget, through the module's own arithmetic.
     *
     * Delegated rather than re-implemented: `BudgetSummary::ofQuery()` is the
     * register's header, the event's budget tab and the report's source, so the
     * dashboards must read the same numbers those screens read.
     */
    public static function budget(): BudgetSummary
    {
        return self::memo(__FUNCTION__, static fn (): BudgetSummary => BudgetSummary::ofQuery(BudgetEvent::query()));
    }

    /**
     * The realised spend per calendar month, oldest first, keyed `Y-m`.
     *
     * The window is the last `$months` calendar months ending this month —
     * whole months, so a figure is never split across a boundary. Every month
     * of the window is present, `0` where nothing was spent: a trend line with
     * a hole in it reads as "no data", not as "no money".
     *
     * `date_format()` is the MySQL dialect, which is the connection the suite
     * and the deployment run on (phpunit.xml pins `DB_CONNECTION=mysql`).
     *
     * @return array<string, int>
     */
    public static function spendByMonth(int $months = 12): array
    {
        $months = max(1, $months);

        return self::memo(__FUNCTION__.':'.$months, function () use ($months): array {
            $start = now()->startOfMonth()->subMonths($months - 1);
            $end = now()->endOfMonth();

            $rows = Pengeluaran::query()
                ->toBase()
                ->where('tanggal_pengeluaran', '>=', $start->toDateString())
                ->where('tanggal_pengeluaran', '<=', $end->toDateString())
                ->selectRaw("date_format(tanggal_pengeluaran, '%Y-%m') as ym, sum(jumlah) as total")
                ->groupBy('ym')
                ->pluck('total', 'ym');

            $series = [];

            for ($i = 0; $i < $months; $i++) {
                $key = $start->copy()->addMonthsNoOverflow($i)->format('Y-m');
                $series[$key] = (int) ($rows[$key] ?? 0);
            }

            return $series;
        });
    }

    /**
     * The plan per cost category, largest first.
     *
     * The live basis: the rejected lines are outside the plan, so their money
     * is absent from both the categories and the total they add up to.
     *
     * @return array<string, int>
     */
    public static function budgetByCategory(): array
    {
        return self::memo(__FUNCTION__, function (): array {
            $categories = [];

            foreach (self::liveLines() as $line) {
                $category = (string) $line->kategori_biaya;

                $categories[$category] = ($categories[$category] ?? 0) + (int) $line->anggaran;
            }

            // Largest first; a tie keeps the alphabet so the order is stable
            // between two renders of the same data.
            uksort($categories, static function (string $a, string $b) use ($categories): int {
                return [$categories[$b], $a] <=> [$categories[$a], $b];
            });

            return $categories;
        });
    }

    /**
     * The plan and its realisation per event, largest plan first.
     *
     * `percent` is `null` when the event has no plan to divide by — never
     * `0.0`, because "no plan" and "nothing spent" are different sentences.
     * `over` is true when the realisation passes the plan.
     *
     * Only live events are listed: a soft-deleted event's lines still count in
     * `budget()`, but a dashboard has no business naming an event that is gone.
     *
     * @return list<array{name: string, anggaran: int, realisasi: int, percent: float|null, over: bool}>
     */
    public static function budgetByEvent(int $limit = 6): array
    {
        if ($limit <= 0) {
            return [];
        }

        return self::memo(__FUNCTION__.':'.$limit, function () use ($limit): array {
            $spend = self::spendByLine();
            $anggaran = [];
            $realisasi = [];

            foreach (self::liveLines() as $line) {
                $eventId = (int) $line->event_id;

                $anggaran[$eventId] = ($anggaran[$eventId] ?? 0) + (int) $line->anggaran;
                $realisasi[$eventId] = ($realisasi[$eventId] ?? 0) + ($spend[(int) $line->id] ?? 0);
            }

            if ($anggaran === []) {
                return [];
            }

            $names = self::eventNames(array_keys($anggaran));

            $rows = [];

            foreach ($anggaran as $eventId => $planned) {
                if (! array_key_exists($eventId, $names)) {
                    continue;
                }

                $spent = $realisasi[$eventId] ?? 0;

                $rows[] = [
                    'name' => $names[$eventId],
                    'anggaran' => $planned,
                    'realisasi' => $spent,
                    'percent' => $planned === 0 ? null : round($spent / $planned * 100, 1),
                    'over' => $spent > $planned,
                ];
            }

            // Largest plan first; a tie reads alphabetically, so the same data
            // renders in the same order twice.
            usort($rows, static function (array $a, array $b): int {
                return [$b['anggaran'], $a['name']] <=> [$a['anggaran'], $b['name']];
            });

            return array_slice($rows, 0, $limit);
        });
    }

    /**
     * What is waiting for the Owner's decision, by queue.
     *
     * The three queues of the approval centre: the budget lines, the vendor
     * relations, and the content proposals — the last one is the union of the
     * six content types, so it is counted through `ContentList` rather than a
     * table.
     *
     * @return array{budgets: int, vendors: int, content: int}
     */
    public static function pending(): array
    {
        return self::memo(__FUNCTION__, static function (): array {
            $content = ContentList::pending();

            return [
                'budgets' => BudgetEvent::query()
                    ->where('status_budget', BudgetEventStatus::MenungguPersetujuan->value)
                    ->count(),
                'vendors' => EventVendor::query()
                    ->where('status_vendor', EventVendorStatus::MenungguPersetujuan->value)
                    ->count(),
                // The union cannot answer `count()` itself: an aggregate over a
                // union would drop the sub-selects' columns, so the union is
                // counted as a derived table.
                'content' => (int) DB::query()->fromSub($content, 'pending_content')->count(),
            ];
        });
    }

    /**
     * The event/category pairs whose spend passed their plan, largest excess
     * first.
     *
     * `amount` is the excess — `realisasi - anggaran` — not the spend: the
     * screen's sentence is "over by", so the number is the overrun.
     *
     * @return list<array{event: string, category: string, amount: int}>
     */
    public static function overspend(int $limit = 5): array
    {
        if ($limit <= 0) {
            return [];
        }

        return self::memo(__FUNCTION__.':'.$limit, function () use ($limit): array {
            $spend = self::spendByLine();
            $groups = [];

            foreach (self::liveLines() as $line) {
                $eventId = (int) $line->event_id;
                $key = $eventId.'|'.$line->kategori_biaya;

                $groups[$key] ??= [
                    'event_id' => $eventId,
                    'category' => (string) $line->kategori_biaya,
                    'anggaran' => 0,
                    'realisasi' => 0,
                ];

                $groups[$key]['anggaran'] += (int) $line->anggaran;
                $groups[$key]['realisasi'] += $spend[(int) $line->id] ?? 0;
            }

            $overspent = array_filter(
                $groups,
                static fn (array $group): bool => $group['realisasi'] > $group['anggaran'],
            );

            if ($overspent === []) {
                return [];
            }

            $names = self::eventNames(array_map(
                static fn (array $group): int => $group['event_id'],
                $overspent,
            ));

            $rows = [];

            foreach ($overspent as $group) {
                if (! array_key_exists($group['event_id'], $names)) {
                    continue;
                }

                $rows[] = [
                    'event' => $names[$group['event_id']],
                    'category' => $group['category'],
                    'amount' => $group['realisasi'] - $group['anggaran'],
                ];
            }

            usort($rows, static function (array $a, array $b): int {
                return [$b['amount'], $a['event'], $a['category']]
                    <=> [$a['amount'], $b['event'], $b['category']];
            });

            return array_slice($rows, 0, $limit);
        });
    }

    /**
     * Forget every computed figure.
     *
     * The memo lives for a request, which is one process in a test: a test that
     * writes rows between two reads calls this so the second read sees them.
     */
    public static function reset(): void
    {
        self::$memo = [];
    }

    /**
     * The plan's lines, without the refused ones.
     *
     * One query serves every breakdown: the category split, the per-event
     * split and the overspend list are three folds of the same rows, so they
     * cannot disagree about which lines the plan contains.
     *
     * @return list<object{id: int|string, event_id: int|string, kategori_biaya: string, anggaran: int|string}>
     */
    private static function liveLines(): array
    {
        return self::memo('liveLines', static function (): array {
            return BudgetEvent::query()
                ->toBase()
                ->where('status_budget', '!=', BudgetEventStatus::Ditolak->value)
                ->get(['id', 'event_id', 'kategori_biaya', 'anggaran'])
                ->all();
        });
    }

    /**
     * The realisation per budget line — the live expenses of the live lines.
     *
     * The same rule `BudgetSummary::ofQuery()` applies to the total: an expense
     * belongs to the plan through its line, so the line that is outside the
     * plan takes its expenses with it.
     *
     * @return array<int, int> budget line id => realised amount
     */
    private static function spendByLine(): array
    {
        return self::memo('spendByLine', static function (): array {
            $ids = array_map(static fn (object $line): int => (int) $line->id, self::liveLines());

            if ($ids === []) {
                return [];
            }

            $rows = Pengeluaran::query()
                ->toBase()
                ->whereIn('budget_event_id', $ids)
                ->selectRaw('budget_event_id, sum(jumlah) as total')
                ->groupBy('budget_event_id')
                ->pluck('total', 'budget_event_id');

            $spend = [];

            foreach ($rows as $lineId => $total) {
                $spend[(int) $lineId] = (int) $total;
            }

            return $spend;
        });
    }

    /**
     * The live events' names, keyed by id.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private static function eventNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $names = [];

        foreach (Event::query()->whereIn('id', $ids)->pluck('nama_event', 'id') as $id => $name) {
            $names[(int) $id] = (string) $name;
        }

        return $names;
    }

    /**
     * Compute once per request, or hand back what was already computed.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $compute
     * @return TValue
     */
    private static function memo(string $key, Closure $compute): mixed
    {
        if (! array_key_exists($key, self::$memo)) {
            self::$memo[$key] = $compute();
        }

        return self::$memo[$key];
    }
}
