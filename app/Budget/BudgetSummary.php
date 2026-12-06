<?php

namespace App\Budget;

use App\Enums\BudgetEventStatus;
use App\Enums\BudgetLimitStatus;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\Pengeluaran;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one home of the budgeting module's arithmetic.
 *
 * Every screen that shows money — the register's header, the event's budget
 * tab, and Phase 6's report — must call this class so they cannot disagree.
 * The only exclusion is a line whose approval status is Ditolak: the master
 * plan rules that refused money is outside the plan, while the line itself
 * still reports what it asked for (concept/07-budgeting.md:94-115).
 */
final readonly class BudgetSummary
{
    public function __construct(
        public int $anggaran,
        public int $realisasi,
    ) {}

    /**
     * The event's figures: every live, non-rejected line, and the live expenses
     * of those lines. One query plus one eager load.
     */
    public static function ofEvent(Event $event): self
    {
        $budgets = BudgetEvent::query()
            ->where('event_id', $event->id)
            ->where('status_budget', '!=', BudgetEventStatus::Ditolak->value)
            ->with('expenses')
            ->get();

        return new self(
            (int) $budgets->sum('anggaran'),
            (int) $budgets->sum(static fn (BudgetEvent $budget): int => $budget->realisasi()),
        );
    }

    /** One line's own figures, whatever its approval status. */
    public static function ofBudget(BudgetEvent $budget): self
    {
        return new self((int) $budget->anggaran, $budget->realisasi());
    }

    /**
     * The same rule in SQL, for a register whose rows are not all loaded.
     *
     * Two aggregates over one filtered builder; a test pins that it agrees
     * with `ofEvent()` over the same rows.
     */
    public static function ofQuery(Builder $query): self
    {
        $live = (clone $query)->where('status_budget', '!=', BudgetEventStatus::Ditolak->value);

        $anggaran = (int) (clone $live)->sum('anggaran');

        $realisasi = (int) Pengeluaran::query()
            ->whereIn('budget_event_id', (clone $live)->select('id'))
            ->sum('jumlah');

        return new self($anggaran, $realisasi);
    }

    /** Remaining, which may be negative when the spend passes the plan. */
    public function sisa(): int
    {
        return $this->anggaran - $this->realisasi;
    }

    /**
     * Tenths of a percent, so no float ever touches the figures; null when
     * there is no budget to divide by — a `0%` there would be a lie.
     */
    public function usagePercentTenths(): ?int
    {
        return $this->anggaran === 0
            ? null
            : (int) round($this->realisasi / $this->anggaran * 1000);
    }

    public function statusBatas(): BudgetLimitStatus
    {
        return $this->realisasi > $this->anggaran
            ? BudgetLimitStatus::Melebihi
            : BudgetLimitStatus::DalamBatas;
    }

    /**
     * `85%` (the specification's own figure) for a whole value, `85,3%`
     * otherwise, `—` when there is no percentage to show.
     */
    public static function formatPercent(?int $tenths): string
    {
        if ($tenths === null) {
            return '—';
        }

        $whole = intdiv($tenths, 10);
        $fraction = $tenths % 10;

        return $fraction === 0 ? $whole.'%' : $whole.','.$fraction.'%';
    }
}
