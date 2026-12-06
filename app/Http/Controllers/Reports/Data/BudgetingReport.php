<?php

namespace App\Http\Controllers\Reports\Data;

use App\Budget\BudgetSummary;
use App\Enums\BudgetEventStatus;
use App\Enums\BudgetLimitStatus;
use App\Models\BudgetEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The budgeting report (concept/08-reports-audit.md:58-64,
 * concept/pages/reports.md:38-44).
 *
 * The report reads the live budget lines: the latest figures, including the
 * changes the Owner has not approved yet. Every number comes from
 * `App\Budget\BudgetSummary` — the one home of the module's arithmetic — so
 * the report cannot disagree with the budget register or the event's own
 * budget tab.
 */
final class BudgetingReport
{
    /**
     * The report's page size — the house's.
     */
    private const PER_PAGE = 25;

    public function __construct(private readonly ReportFilters $filters) {}

    /**
     * The filtered budget lines, ordered.
     *
     * The event, then the cost category. The line's event and its expenses
     * are eager loaded, because the realisation is the sum of the expenses
     * and a screen that read them one line at a time would ask the database
     * once per row.
     */
    public function query(): Builder
    {
        return BudgetEvent::query()
            ->with(['event', 'expenses'])
            ->when(
                $this->filters->event !== null,
                fn (Builder $query) => $query->where('event_id', $this->filters->event),
            )
            ->when(
                $this->filters->kategori !== null,
                fn (Builder $query) => $query->where('kategori_biaya', 'like', '%'.$this->filters->kategori.'%'),
            )
            ->orderBy('event_id')
            ->orderBy('kategori_biaya');
    }

    /**
     * The filtered budget lines, one page of them.
     */
    public function rows(): LengthAwarePaginator
    {
        return $this->query()->paginate(self::PER_PAGE);
    }

    /**
     * The figures of the whole filtered set.
     *
     * The summary covers the set and not the page: a total that moved
     * between page 1 and page 2 would be worse than none. A refused line is
     * outside the plan, exactly as it is in the budget register.
     */
    public function summary(): BudgetSummary
    {
        return BudgetSummary::ofQuery($this->query()->reorder());
    }

    /**
     * One line's own figures.
     *
     * The realisation is the line's own accessor and the remaining, the
     * percentage and the limit status come from the budget module: the view
     * never subtracts money by hand.
     *
     * @return array{anggaran: int, realisasi: int, sisa: int, tenths: ?int, batas: BudgetLimitStatus}
     */
    public function line(BudgetEvent $line): array
    {
        $summary = BudgetSummary::ofBudget($line);

        return [
            'anggaran' => $summary->anggaran,
            'realisasi' => $summary->realisasi,
            'sisa' => $summary->sisa(),
            'tenths' => $summary->usagePercentTenths(),
            'batas' => $summary->statusBatas(),
        ];
    }

    /**
     * Whether the filtered set holds a refused line.
     *
     * A refused line is shown but sits outside the totals, so the screen
     * says so — once, in one line — whenever there is one.
     */
    public function hasRejectedLine(): bool
    {
        return $this->query()
            ->reorder()
            ->where('status_budget', BudgetEventStatus::Ditolak->value)
            ->exists();
    }
}
