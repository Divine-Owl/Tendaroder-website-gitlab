<?php

namespace App\Http\Controllers\Reports\Data;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * The event report (concept/08-reports-audit.md:38-46,
 * concept/pages/reports.md:25-29).
 *
 * The report reads the live event table: every event, with its date, its
 * location and its status, narrowed by the status and the period the reader
 * chose. It writes nothing and audits nothing.
 */
final class EventReport
{
    /**
     * The report's page size — the house's.
     */
    private const PER_PAGE = 25;

    public function __construct(private readonly ReportFilters $filters) {}

    /**
     * The filtered events, ordered.
     *
     * The newest first, and the newest id first among the events of one
     * date, so the order is stable across the pages. The query is the seam
     * the print view and the CSV read: they render what this returns.
     */
    public function query(): Builder
    {
        return Event::query()
            ->when(
                $this->filters->status !== null,
                fn (Builder $query) => $query->where('status_event', $this->filters->status),
            )
            ->when(
                $this->filters->from !== null,
                fn (Builder $query) => $query->whereDate('tanggal_event', '>=', $this->filters->from),
            )
            ->when(
                $this->filters->to !== null,
                fn (Builder $query) => $query->whereDate('tanggal_event', '<=', $this->filters->to),
            )
            ->orderByDesc('tanggal_event')
            ->orderByDesc('id');
    }

    /**
     * The filtered events, one page of them.
     */
    public function rows(): LengthAwarePaginator
    {
        return $this->query()->paginate(self::PER_PAGE);
    }

    /**
     * The count of events per status.
     *
     * Every status of the enum, in the enum's order, zeros included: a
     * distribution with a missing row reads as a bug, and a zero reads as a
     * fact. The count covers the whole filtered set, not the page.
     *
     * @return list<array{status: EventStatus, count: int}>
     */
    public function statusSummary(): array
    {
        $counts = [];

        $rows = $this->query()
            ->reorder()
            ->select('status_event', DB::raw('count(*) as aggregate'))
            ->groupBy('status_event')
            ->get();

        foreach ($rows as $row) {
            $counts[$row->status_event->value] = (int) $row->aggregate;
        }

        $summary = [];

        foreach (EventStatus::cases() as $status) {
            $summary[] = ['status' => $status, 'count' => $counts[$status->value] ?? 0];
        }

        return $summary;
    }

    /**
     * The number of events in the filtered set.
     */
    public function total(): int
    {
        return $this->query()->reorder()->count();
    }
}
