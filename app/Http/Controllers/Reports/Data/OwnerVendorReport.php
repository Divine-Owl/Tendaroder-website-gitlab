<?php

namespace App\Http\Controllers\Reports\Data;

use App\Enums\EventVendorStatus;
use App\Models\ApprovalSnapshot;
use App\Models\EventVendor;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

/**
 * The Owner's vendor report (concept/08-reports-audit.md:48-56,
 * concept/pages/reports.md:56-61).
 *
 * Two readings on one screen, because the two facts are frozen differently:
 * the register — names, service types, contacts, statuses — is read live,
 * because a contact number does not need freezing, while the cooperation
 * block is read from the approval snapshots, because a cooperation decision
 * does.
 *
 * The cooperation block's variance is a status, not a number: the frozen
 * status, and the live status beside it when the two differ. The same
 * principle as the money variance — what moved after the approval — in the
 * vocabulary that has no arithmetic.
 */
final class OwnerVendorReport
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
        'id_event_vendor' => 0,
        'id_event' => null,
        'nama_event' => null,
        'tanggal_event' => null,
        'id_vendor' => null,
        'nama_vendor' => '',
        'jenis_vendor' => '',
        'id_kebutuhan' => null,
        'nama_kebutuhan' => '',
        'status_vendor' => null,
    ];

    /**
     * The cells a frozen row shows when its names are gone.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const NOT_FOUND = [
        'vendor' => ['id' => 'Vendor tidak ditemukan', 'en' => 'Vendor not found'],
        'event' => ['id' => 'Event tidak ditemukan', 'en' => 'Event not found'],
        'kebutuhan' => ['id' => 'Kebutuhan tidak ditemukan', 'en' => 'Need not found'],
    ];

    /**
     * The live relations, keyed by id, the deactivated ones included.
     *
     * @var array<int, EventVendor>|null
     */
    private ?array $liveRelations = null;

    /**
     * The operative snapshots, keyed by the relation's id.
     *
     * @var array<int, ApprovalSnapshot>|null
     */
    private ?array $latest = null;

    public function __construct(
        private readonly ReportFilters $filters,
        private readonly ?CarbonInterface $asOf,
    ) {}

    /**
     * The live vendor register, paginated at 25 on `page`.
     */
    public function vendors(): LengthAwarePaginator
    {
        return $this->register()->vendors();
    }

    /**
     * The live vendor register as a reading.
     *
     * The register is live for the Owner too — a contact number is not
     * frozen (R8) — so it is the operational builder, with the Owner's
     * filters. The print view and the CSV read this, so the register they
     * show is the register the screen shows.
     */
    public function register(): VendorReport
    {
        return new VendorReport($this->registerFilters());
    }

    /**
     * The frozen cooperation rows, paginated at 25 on `relation_page`.
     *
     * The block paginates on its own parameter: the register and the
     * cooperation block share the screen, and a shared page name would move
     * both at once.
     */
    public function relations(): LengthAwarePaginator
    {
        $rows = $this->frozenRelations();

        $page = Paginator::resolveCurrentPage('relation_page');

        return new LengthAwarePaginator(
            array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            count($rows),
            self::PER_PAGE,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'relation_page',
            ],
        );
    }

    /**
     * One frozen cooperation row, with its status variance.
     *
     * @return array{
     *   vendor:string, jenis:string, event:string, kebutuhan:string,
     *   status:EventVendorStatus, approved_at:CarbonInterface,
     *   live_status:?EventVendorStatus, nonaktif:bool
     * }
     */
    public function relation(ApprovalSnapshot $snapshot): array
    {
        $frozen = Snapshot::frozen($snapshot, self::DEFAULTS);

        $live = $this->liveRelation($snapshot->entity_id);

        // A relation deactivated after the approval keeps its frozen chip and
        // its marker, and shows no live status: there is no live relation to
        // compare it with.
        $nonaktif = $live === null || $live->deleted_at !== null;

        $status = EventVendorStatus::tryFrom((string) ($frozen['status_vendor'] ?? ''))
            ?? $live?->status_vendor
            ?? EventVendorStatus::MenungguPersetujuan;

        $liveStatus = null;

        if (! $nonaktif && $live->status_vendor !== $status) {
            $liveStatus = $live->status_vendor;
        }

        return [
            'vendor' => $this->name($frozen, 'nama_vendor', $live?->vendor?->nama_vendor, 'vendor'),
            'jenis' => $this->name($frozen, 'jenis_vendor', $live?->vendor?->jenis_vendor, 'vendor'),
            'event' => $this->name($frozen, 'nama_event', $live?->event?->nama_event, 'event'),
            'kebutuhan' => $this->name($frozen, 'nama_kebutuhan', $live?->need?->nama_kebutuhan, 'kebutuhan'),
            'status' => $status,
            'approved_at' => $snapshot->approved_at,
            'live_status' => $liveStatus,
            'nonaktif' => $nonaktif,
        ];
    }

    /**
     * The frozen rows: the operative snapshot per relation, narrowed and
     * ordered.
     *
     * The whole set, not a page of it: the print view and the CSV export
     * read this, so an export cannot be one page of the screen (the master
     * plan's R10).
     *
     * @return list<ApprovalSnapshot>
     */
    public function frozenRelations(): array
    {
        $rows = [];

        foreach ($this->latest() as $snapshot) {
            $frozen = Snapshot::frozen($snapshot, self::DEFAULTS);

            // The event is the one attribute a relation never changes, so it
            // is the one that can narrow the frozen rows honestly.
            if ($this->filters->event !== null && $this->eventId($snapshot, $frozen) !== $this->filters->event) {
                continue;
            }

            $rows[] = [
                'snapshot' => $snapshot,
                'event' => $this->eventId($snapshot, $frozen) ?? 0,
                'vendor' => (string) $frozen['nama_vendor'],
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$a['event'], $a['vendor'], $a['snapshot']->entity_id]
            <=> [$b['event'], $b['vendor'], $b['snapshot']->entity_id]);

        return array_map(static fn (array $row): ApprovalSnapshot => $row['snapshot'], $rows);
    }

    /**
     * The operative snapshots, keyed by the relation's id.
     *
     * @return array<int, ApprovalSnapshot>
     */
    private function latest(): array
    {
        return $this->latest ??= Snapshot::latestPerEntity('event_vendor', $this->asOf);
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

        // A payload that does not carry the event still has a live relation
        // that knows it.
        return $this->liveRelation($snapshot->entity_id)?->event_id;
    }

    /**
     * A name, as the approval froze it, or as the live row still knows it.
     *
     * @param  array<string, mixed>  $frozen
     */
    private function name(array $frozen, string $key, ?string $live, string $fallback): string
    {
        $name = $frozen[$key] ?? null;

        if (is_string($name) && $name !== '') {
            return $name;
        }

        if (is_string($live) && $live !== '') {
            return $live;
        }

        return self::NOT_FOUND[$fallback]['id'].' / '.self::NOT_FOUND[$fallback]['en'];
    }

    /**
     * The live relation, the deactivated one included.
     */
    private function liveRelation(int $id): ?EventVendor
    {
        return $this->liveRelations()[$id] ?? null;
    }

    /**
     * The live relations the frozen rows name, keyed by id.
     *
     * @return array<int, EventVendor>
     */
    private function liveRelations(): array
    {
        if ($this->liveRelations === null) {
            $ids = array_keys($this->latest());

            $this->liveRelations = $ids === []
                ? []
                : EventVendor::withTrashed()
                    ->with(['vendor', 'need', 'event'])
                    ->whereIn('id', $ids)
                    ->get()
                    ->keyBy('id')
                    ->all();
        }

        return $this->liveRelations;
    }

    /**
     * The filters the live register honours.
     *
     * The event, and only the event: a frozen reading cannot be narrowed by a
     * live column, because a service type or a status renamed after the
     * approval would filter the frozen row by a name the snapshot never
     * carried (concept/pages/reports.md:56-61).
     */
    private function registerFilters(): ReportFilters
    {
        return new ReportFilters(
            report: 'vendor',
            event: $this->filters->event,
            page: $this->filters->page,
        );
    }
}
