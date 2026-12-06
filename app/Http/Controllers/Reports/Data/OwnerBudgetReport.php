<?php

namespace App\Http\Controllers\Reports\Data;

use App\Budget\BudgetSummary;
use App\Enums\BudgetLimitStatus;
use App\Models\ApprovalSnapshot;
use App\Models\BudgetEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * The Owner's budgeting report (concept/08-reports-audit.md:58-70,
 * concept/pages/reports.md:56-61).
 *
 * The figures are the frozen ones: what the Owner approved, read out of the
 * approval snapshots. Nothing here is live but the variance, which is exactly
 * what the comparison is for — the remaining amount the Owner approved
 * (`sisa_live - sisa_snapshot`), so a re-priced line and a later expense both
 * show up in one column.
 *
 * The arithmetic is the budget module's own: the frozen percentage and limit
 * come from `App\Budget\BudgetSummary`, so this report cannot disagree with
 * the budget register about what 85% means.
 */
final class OwnerBudgetReport
{
    /**
     * The report's page size — the house's.
     */
    private const PER_PAGE = 25;

    /**
     * The frozen keys this report reads, with the value each one falls back
     * to when the payload does not carry it.
     *
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'id_budget' => 0,
        'id_event' => null,
        'nama_event' => null,
        'tanggal_event' => null,
        'nama_anggaran' => '',
        'kategori_biaya' => '',
        'anggaran' => 0,
        'realisasi' => 0,
        'sisa' => 0,
        'status_batas' => null,
    ];

    /**
     * The cell a frozen row shows when even its event is gone.
     *
     * @var array{id: string, en: string}
     */
    private const EVENT_NOT_FOUND = [
        'id' => 'Event tidak ditemukan',
        'en' => 'Event not found',
    ];

    /**
     * The live budget lines, keyed by id, the deactivated ones included.
     *
     * @var array<int, BudgetEvent>|null
     */
    private ?array $liveLines = null;

    /**
     * The operative snapshots, keyed by the budget line's id.
     *
     * @var array<int, ApprovalSnapshot>|null
     */
    private ?array $latest = null;

    public function __construct(
        private readonly ReportFilters $filters,
        private readonly ?CarbonInterface $asOf,
    ) {}

    /**
     * The frozen rows, paginated at 25, ordered by event then budget name.
     *
     * The rows are sliced in PHP rather than in SQL: `approval_snapshots` has
     * no event column, so the reading is filtered and ordered here. The set is
     * bounded by the number of approvals and a snapshot is immutable, so a
     * page can never shift under the reader.
     */
    public function rows(): LengthAwarePaginator
    {
        $rows = $this->frozenRows();

        $page = Paginator::resolveCurrentPage('page');

        return new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($rows),
            self::PER_PAGE,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ],
        );
    }

    /**
     * One frozen row, with its variance.
     *
     * @return array{
     *   nama_event:string, nama_anggaran:string, kategori_biaya:string,
     *   anggaran:int, realisasi:int, sisa:int, tenths:?int,
     *   batas:BudgetLimitStatus, approved_at:CarbonInterface,
     *   selisih:?int, nonaktif:bool
     * }
     */
    public function line(ApprovalSnapshot $snapshot): array
    {
        $frozen = Snapshot::frozen($snapshot, self::DEFAULTS);

        $anggaran = (int) $frozen['anggaran'];
        $realisasi = (int) $frozen['realisasi'];
        $sisa = (int) $frozen['sisa'];

        // The frozen figures go through the budget module's own arithmetic.
        $figures = new BudgetSummary($anggaran, $realisasi);

        // The frozen limit status is the approved one; the derived one is the
        // fallback for a payload that does not carry it.
        $batas = BudgetLimitStatus::tryFrom((string) ($frozen['status_batas'] ?? ''))
            ?? $figures->statusBatas();

        $live = $this->liveLine($snapshot->entity_id);

        // A deactivated line has no live figure to subtract from, so it shows
        // its frozen figures and no sign at all.
        $nonaktif = $live === null || $live->deleted_at !== null;

        $selisih = null;

        if (! $nonaktif) {
            $selisih = BudgetSummary::ofBudget($live)->sisa() - $sisa;
        }

        return [
            'nama_event' => $this->eventName($snapshot, $frozen),
            'nama_anggaran' => (string) $frozen['nama_anggaran'],
            'kategori_biaya' => (string) $frozen['kategori_biaya'],
            'anggaran' => $anggaran,
            'realisasi' => $realisasi,
            'sisa' => $sisa,
            'tenths' => $figures->usagePercentTenths(),
            'batas' => $batas,
            'approved_at' => $snapshot->approved_at,
            'selisih' => $selisih,
            'nonaktif' => $nonaktif,
        ];
    }

    /**
     * The figures of the whole frozen set.
     *
     * The totals cover the set and not the page: a total that moved between
     * page 1 and page 2 would be worse than none. The limit status is
     * derived from the frozen totals rather than summed from the rows' own
     * chips.
     *
     * @return array{anggaran:int, realisasi:int, sisa:int, tenths:?int, batas:BudgetLimitStatus, selisih:int}
     */
    public function summary(): array
    {
        $anggaran = 0;
        $realisasi = 0;
        $sisa = 0;
        $selisih = 0;

        foreach ($this->frozenRows() as $snapshot) {
            $line = $this->line($snapshot);

            $anggaran += $line['anggaran'];
            $realisasi += $line['realisasi'];
            $sisa += $line['sisa'];
            $selisih += $line['selisih'] ?? 0;
        }

        $figures = new BudgetSummary($anggaran, $realisasi);

        return [
            'anggaran' => $anggaran,
            'realisasi' => $realisasi,
            'sisa' => $sisa,
            'tenths' => $figures->usagePercentTenths(),
            'batas' => $figures->statusBatas(),
            'selisih' => $selisih,
        ];
    }

    /**
     * The number of matching budget lines with no approved snapshot.
     *
     * A line that was never approved has no approved figure, so it is not in
     * this report; the screen says how many there are, so a line that
     * vanished is never a mystery.
     */
    public function excludedCount(): int
    {
        $snapshotted = array_map(
            static fn (ApprovalSnapshot $snapshot): int => $snapshot->entity_id,
            $this->frozenRows(),
        );

        return BudgetEvent::query()
            ->when(
                $this->filters->event !== null,
                fn (Builder $query) => $query->where('event_id', $this->filters->event),
            )
            ->whereNotIn('id', $snapshotted)
            ->count();
    }

    /**
     * The frozen rows: the operative snapshot per budget line, narrowed and
     * ordered.
     *
     * The whole set, not a page of it: the print view and the CSV export
     * read this, so an export cannot be one page of the screen (the master
     * plan's R10).
     *
     * @return list<ApprovalSnapshot>
     */
    public function frozenRows(): array
    {
        $rows = [];

        foreach ($this->latest() as $snapshot) {
            $frozen = Snapshot::frozen($snapshot, self::DEFAULTS);

            // The event is the one attribute a budget line never changes, so
            // it is the one that can narrow the frozen rows honestly.
            if ($this->filters->event !== null && $this->eventId($snapshot, $frozen) !== $this->filters->event) {
                continue;
            }

            $rows[] = [
                'snapshot' => $snapshot,
                'event' => $this->eventName($snapshot, $frozen),
                'name' => (string) $frozen['nama_anggaran'],
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$a['event'], $a['name'], $a['snapshot']->entity_id]
            <=> [$b['event'], $b['name'], $b['snapshot']->entity_id]);

        return array_map(static fn (array $row): ApprovalSnapshot => $row['snapshot'], $rows);
    }

    /**
     * The operative snapshots, keyed by the budget line's id.
     *
     * @return array<int, ApprovalSnapshot>
     */
    private function latest(): array
    {
        return $this->latest ??= Snapshot::latestPerEntity('budget', $this->asOf);
    }

    /**
     * The event a frozen row belongs to.
     *
     * @param  array<string, mixed>  $frozen
     */
    private function eventId(ApprovalSnapshot $snapshot, array $frozen): ?int
    {
        $id = $frozen['id_event'] ?? null;

        if (is_numeric($id)) {
            return (int) $id;
        }

        // A payload that does not carry the event still has a live line that
        // knows it.
        return $this->liveLine($snapshot->entity_id)?->event_id;
    }

    /**
     * The event's name, as the approval froze it.
     *
     * @param  array<string, mixed>  $frozen
     */
    private function eventName(ApprovalSnapshot $snapshot, array $frozen): string
    {
        $name = $frozen['nama_event'] ?? null;

        if (is_string($name) && $name !== '') {
            return $name;
        }

        $live = $this->liveLine($snapshot->entity_id)?->event?->nama_event;

        if (is_string($live) && $live !== '') {
            return $live;
        }

        return self::EVENT_NOT_FOUND['id'].' / '.self::EVENT_NOT_FOUND['en'];
    }

    /**
     * The live line, the deactivated one included.
     *
     * A deactivated line still belongs to its event, so the line is read
     * through the scope that keeps it.
     */
    private function liveLine(int $id): ?BudgetEvent
    {
        return $this->liveLines()[$id] ?? null;
    }

    /**
     * The live budget lines the frozen rows name, keyed by id.
     *
     * @return array<int, BudgetEvent>
     */
    private function liveLines(): array
    {
        if ($this->liveLines === null) {
            $ids = array_keys($this->latest());

            $this->liveLines = $ids === []
                ? []
                : BudgetEvent::withTrashed()
                    ->with('expenses')
                    ->whereIn('id', $ids)
                    ->get()
                    ->keyBy('id')
                    ->all();
        }

        return $this->liveLines;
    }
}
