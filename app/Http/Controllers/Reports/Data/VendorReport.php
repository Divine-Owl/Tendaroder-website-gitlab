<?php

namespace App\Http\Controllers\Reports\Data;

use App\Models\EventVendor;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The vendor report (concept/08-reports-audit.md:48-56,
 * concept/pages/reports.md:31-36).
 *
 * Two readings on one screen: the vendor register — the directory of the
 * vendors and their own status — and the relations, which say which vendor
 * was used on which event and for which need. The relations resolve their
 * vendor and their need through the relations that keep the name after a
 * deactivation, so an inactive vendor still names itself in an old relation.
 */
final class VendorReport
{
    /**
     * Each block's page size — the house's.
     */
    private const PER_PAGE = 25;

    public function __construct(private readonly ReportFilters $filters) {}

    /**
     * The filtered vendors, ordered.
     *
     * A directory: the name, then the id, so two vendors of one name keep a
     * stable order across the pages.
     */
    public function vendorsQuery(): Builder
    {
        return Vendor::query()
            ->when(
                $this->filters->jenis !== null,
                fn (Builder $query) => $query->where('jenis_vendor', 'like', '%'.$this->filters->jenis.'%'),
            )
            ->when(
                $this->filters->status_vendor !== null,
                fn (Builder $query) => $query->where('status_vendor', $this->filters->status_vendor),
            )
            ->when(
                $this->filters->event !== null,
                fn (Builder $query) => $query->whereHas(
                    'eventVendors',
                    fn (Builder $relation) => $relation->where('event_id', $this->filters->event),
                ),
            )
            ->orderBy('nama_vendor')
            ->orderBy('id');
    }

    /**
     * The filtered vendors, one page of them.
     */
    public function vendors(): LengthAwarePaginator
    {
        return $this->vendorsQuery()->paginate(self::PER_PAGE);
    }

    /**
     * The filtered relations, ordered.
     *
     * The event filter narrows the relations directly. The order is the
     * event, then the vendor: deterministic, and no join to earn it.
     */
    public function relationsQuery(): Builder
    {
        return EventVendor::query()
            ->with(['vendor', 'need', 'event'])
            ->when(
                $this->filters->event !== null,
                fn (Builder $query) => $query->where('event_id', $this->filters->event),
            )
            ->orderBy('event_id')
            ->orderBy('vendor_id');
    }

    /**
     * The filtered relations, one page of them.
     *
     * The relations paginate on their own parameter: one screen cannot hold
     * two paginators under one page name.
     */
    public function relations(): LengthAwarePaginator
    {
        return $this->relationsQuery()->paginate(self::PER_PAGE, ['*'], 'relasi_page');
    }
}
