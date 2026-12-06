<?php

namespace App\Http\Controllers\Reports;

use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Data\CsvExport;
use App\Http\Controllers\Reports\Data\EventReport;
use App\Http\Controllers\Reports\Data\OwnerBudgetReport;
use App\Http\Controllers\Reports\Data\OwnerVendorReport;
use App\Http\Controllers\Reports\Data\ReportFilters;
use App\Http\Controllers\Reports\Data\ReportRegistry;
use App\Http\Controllers\Reports\Data\Rupiah;
use App\Models\Event;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * The Owner's reports (concept/08-reports-audit.md:58-70,
 * concept/pages/reports.md:56-61).
 *
 * The Owner reads the same three reports as the staff and the Manager, but
 * from another source: the figures the Owner approved, read out of the
 * approval snapshots, with the variance beside them — what moved after the
 * approval. The event report is the exception: an event is never frozen, so
 * that reading is live and the screen says so.
 *
 * The screen is the Owner's alone. The module capability cannot express it —
 * it grants `read` to the Manager, the Staff, the Owner and the Web Manager
 * alike — so the guard is the role itself, on the server, on every request.
 *
 * Nothing here writes: no snapshot, no audit row, no transaction. A report
 * that froze its own reading would make the audit trail describe a decision
 * nobody made.
 */
class OwnerReportController extends Controller
{
    /**
     * The screen's bilingual copy.
     *
     * One map, one rule key per line, Indonesian first and English beneath.
     * A view reads the line it needs and never compares a message string.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Laporan Owner', 'en' => 'Owner reports'],
        'event_live' => [
            'id' => 'Event tidak pernah dibekukan. Laporan ini membaca data terkini.',
            'en' => 'Events are never frozen. This report reads live data.',
        ],
        'event_live_section' => ['id' => 'Laporan event langsung', 'en' => 'Live event report'],
        'register' => ['id' => 'Pendaftaran vendor', 'en' => 'Vendor register'],
        'cooperation' => ['id' => 'Kerja sama yang disetujui', 'en' => 'Approved cooperation'],
        'cooperation_note' => [
            'id' => 'Kerja sama dibaca dari snapshot persetujuan, bukan dari data terkini.',
            'en' => 'The cooperation is read from the approval snapshots, not from live data.',
        ],
        'budget_total' => ['id' => 'Total anggaran', 'en' => 'Total budget'],
        'budget_rows' => ['id' => 'Daftar anggaran', 'en' => 'Budget rows'],
        'as_of' => ['id' => 'Tanggal Persetujuan', 'en' => 'As of the approval date'],
        'deactivated' => ['id' => 'Nonaktif', 'en' => 'Deactivated'],
        'excluded_one' => [
            'id' => '1 baris anggaran tanpa snapshot persetujuan tidak ditampilkan.',
            'en' => '1 budget line without an approved snapshot is not shown.',
        ],
        'excluded_many' => [
            'id' => '{n} baris anggaran tanpa snapshot persetujuan tidak ditampilkan.',
            'en' => '{n} budget lines without an approved snapshot are not shown.',
        ],
    ];

    /**
     * The Owner's reading of the three reports.
     */
    public function index(Request $request): View|JsonResponse
    {
        // The guard runs first, on the server, on every request: a hidden
        // control is never the authority.
        $this->authorizeOwner($request);

        [$key, $filters] = $this->resolve($request);

        // The cutoff of the reading: the snapshots approved at or before this
        // day. A value that is not a real date is no cutoff at all.
        $asOf = $this->resolveAsOf($request);

        $builder = $this->builder($key, $filters, $asOf);

        // A fragment request (the filter form's in-place navigation) asks for
        // the report body alone. The frozen reading's body partial carries the
        // same builder, filters, cutoff and copy the full screen passes.
        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('reports.owner-'.$key, [
                    'report' => $key,
                    'title' => self::COPY['title'],
                    'reportTitle' => ReportRegistry::title($key),
                    'filters' => $filters,
                    'asOf' => $asOf?->format('Y-m-d'),
                    'builder' => $builder,
                    'copy' => self::COPY,
                    'rupiah' => fn (int $amount): string => Rupiah::format($amount),
                    'signedRupiah' => fn (int $amount): string => Rupiah::signed($amount),
                    'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
                    'monthLabels' => $this->monthLabels(),
                ])->render(),
            ]);
        }

        return view('reports.owner', [
            'report' => $key,
            'title' => self::COPY['title'],
            'reportTitle' => ReportRegistry::title($key),
            // The Owner may read all three reports, so all three are tabs.
            'tabs' => $this->tabs(),
            'filters' => $filters,
            'asOf' => $asOf?->format('Y-m-d'),
            'builder' => $builder,
            'copy' => self::COPY,
            ...$this->controls($key, $filters, $asOf),
            // The one home of the money format and of the percentage format:
            // the view never renders a figure by hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'signedRupiah' => fn (int $amount): string => Rupiah::signed($amount),
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'monthLabels' => $this->monthLabels(),
            'eventOptions' => $this->eventOptions($key),
        ]);
    }

    /**
     * The Owner's print view of the report the query string names.
     *
     * The frozen figures and the variance, in a view that carries its own
     * stylesheet. `?format=pdf` switches the heading and adds the
     * instruction: the PDF is the reader's browser producing a file, never
     * a file the server writes (the master plan's R11).
     *
     * It writes nothing — not even an audit row, because a GET that wrote
     * on every print preview would flood an immutable record.
     */
    public function printView(Request $request): View
    {
        // The guard runs first, on the server, on every request: a hidden
        // control is never the authority.
        $this->authorizeOwner($request);

        [$key, $filters] = $this->resolve($request);

        $asOf = $this->resolveAsOf($request);

        $builder = $this->builder($key, $filters, $asOf);

        $parameters = $filters->toQueryString();

        if ($asOf !== null) {
            $parameters['as_of'] = $asOf->format('Y-m-d');
        }

        return view('reports.print', [
            'title' => ReportRegistry::title($key),
            'report' => $key,
            'pdf' => $request->query('format') === 'pdf',
            'owner' => true,
            'asOf' => $asOf?->format('Y-m-d'),
            'body' => $this->body($key),
            'builder' => $builder,
            'filters' => $filters,
            'count' => $this->count($key, $builder),
            'eventName' => $this->eventName($filters->event),
            'backUrl' => route('owner.reports.index', $parameters),
            'copy' => self::COPY,
            ...$this->controls($key, $filters, $asOf),
            // The one home of the money format and of the percentage format:
            // the view never renders a figure by hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'signedRupiah' => fn (int $amount): string => Rupiah::signed($amount),
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'monthLabels' => $this->monthLabels(),
        ]);
    }

    /**
     * The CSV export of the Owner's reading.
     *
     * The frozen figures and the variance, in the same file the screen
     * shows. It writes one `ekspor` audit row, before the stream starts: a
     * stream that aborted early would leave no record at all.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        // The guard runs first, on the server, on every request: a hidden
        // control is never the authority.
        $this->authorizeOwner($request);

        [$key, $filters] = $this->resolve($request);

        $asOf = $this->resolveAsOf($request);
        $asOfValue = $asOf?->format('Y-m-d');

        $builder = $this->builder($key, $filters, $asOf);

        $section = null;
        $entity = 'event';

        // The source of the reading, told the truth: a frozen reading is a
        // snapshot, a live one is not.
        $sumber = 'live';

        if ($key === 'vendor') {
            $section = $request->query('section') === 'relations' ? 'relations' : 'vendors';
            $entity = 'vendor';

            if ($section === 'relations') {
                $sumber = 'snapshot';
                $export = CsvExport::ownerVendorRelations($builder, $asOfValue);
            } else {
                $export = CsvExport::ownerVendorRegister($builder->register(), $asOfValue);
            }
        } elseif ($key === 'budgeting') {
            $entity = 'budget';
            $sumber = 'snapshot';
            $export = CsvExport::ownerBudgeting($builder, $asOfValue);
        } else {
            $export = CsvExport::ownerEvent($builder, $asOfValue);
        }

        $payload = ['laporan' => $key];

        if ($section !== null) {
            $payload['seksi'] = $section;
        }

        $payload['format'] = 'csv';
        $payload['filter'] = $this->auditFilter($key, $filters);
        $payload['baris'] = $export->count;
        $payload['sumber'] = $sumber;
        $payload['as_of'] = $asOfValue;

        AuditLogger::record($request->user(), 'ekspor', $entity, null, null, $payload);

        return $export->response();
    }

    /**
     * The export controls of the screen and of the print view.
     *
     * The links carry the current filters and the cutoff, so an export is
     * the reading the reader was looking at. The PDF is the Owner's alone:
     * `?format=pdf` switches the print heading, and the reader's browser
     * produces the file.
     *
     * @return array{printUrl: string, csvUrls: list<array{label: string, url: string}>, pdfUrl: ?string}
     */
    private function controls(string $key, ReportFilters $filters, ?CarbonInterface $asOf): array
    {
        $parameters = $filters->toQueryString();

        if ($asOf !== null) {
            $parameters['as_of'] = $asOf->format('Y-m-d');
        }

        $csvUrls = $key === 'vendor'
            ? [
                [
                    'label' => 'csv_vendor',
                    'url' => route('owner.reports.export.csv', [...$parameters, 'section' => 'vendors']),
                ],
                [
                    'label' => 'csv_relations',
                    'url' => route('owner.reports.export.csv', [...$parameters, 'section' => 'relations']),
                ],
            ]
            : [
                [
                    'label' => 'csv',
                    'url' => route('owner.reports.export.csv', $parameters),
                ],
            ];

        return [
            'printUrl' => route('owner.reports.print', $parameters),
            'csvUrls' => $csvUrls,
            'pdfUrl' => route('owner.reports.print', [...$parameters, 'format' => 'pdf']),
        ];
    }

    /**
     * The applied filters, for the audit row.
     *
     * The navigation is not a filter, and neither is a filter the reading
     * does not honour: the Owner's frozen readings are narrowed by the
     * event alone, so a payload that named a service type would describe a
     * filter that never narrowed anything.
     *
     * @return array<string, mixed>
     */
    private function auditFilter(string $key, ReportFilters $filters): array
    {
        $parameters = $filters->toQueryString();

        unset($parameters['report'], $parameters['page'], $parameters['relasi_page'], $parameters['format']);

        if ($key !== 'event') {
            unset($parameters['jenis'], $parameters['status_vendor'], $parameters['kategori']);
        }

        return $parameters;
    }

    /**
     * The report the request asks for and the filters it carries.
     *
     * The one resolution the screen, the print view and the CSV share: the
     * cutoff and the filters are read once, so an export cannot drift from
     * the screen it was exported from.
     *
     * @return array{0: string, 1: ReportFilters}
     */
    private function resolve(Request $request): array
    {
        $key = $this->resolveReport($request);

        return [$key, ReportFilters::fromRequest($key, $request)];
    }

    /**
     * The Owner's reading of one report.
     */
    private function builder(string $key, ReportFilters $filters, ?CarbonInterface $asOf): EventReport|OwnerVendorReport|OwnerBudgetReport
    {
        return match ($key) {
            'vendor' => new OwnerVendorReport($filters, $asOf),
            'budgeting' => new OwnerBudgetReport($filters, $asOf),
            default => new EventReport($filters),
        };
    }

    /**
     * The print body a report prints through.
     *
     * The event report prints through the operational body: an event is
     * never frozen, so its reading is the live one (R7).
     */
    private function body(string $key): string
    {
        return match ($key) {
            'vendor' => 'reports.partials.print-owner-vendor',
            'budgeting' => 'reports.partials.print-owner-budgeting',
            default => 'reports.partials.print-event',
        };
    }

    /**
     * The number of data rows the print view shows.
     *
     * The whole frozen set, never a page of it: the export is the set, and
     * a count that named one page would be a lie.
     */
    private function count(string $key, EventReport|OwnerVendorReport|OwnerBudgetReport $builder): int
    {
        return match ($key) {
            'vendor' => $builder->register()->vendorsQuery()->reorder()->count(),
            'budgeting' => count($builder->frozenRows()),
            default => $builder->total(),
        };
    }

    /**
     * The name of the event an event filter names.
     *
     * The filter line reads a name rather than an id: an id typed by hand
     * is not a filter anyone can use.
     */
    private function eventName(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        $name = Event::query()->whereKey($id)->value('nama_event');

        return is_string($name) ? $name : null;
    }

    /**
     * The Owner's guard.
     *
     * The module capability cannot express this screen: it says "may read
     * the module", and the Manager, the Staff and the Web Manager may. What
     * is being read here is the Owner's own surface.
     */
    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->role() === Role::Owner, 403);
    }

    /**
     * The report the request asks for.
     *
     * An unknown key is no report at all, so the screen shows its default —
     * the event report, which the Owner may read. The default is fixed
     * rather than capability-derived: the Owner may read all three.
     */
    private function resolveReport(Request $request): string
    {
        $raw = $request->query('report');

        if (is_string($raw) && in_array($raw, ReportRegistry::KEYS, true)) {
            return $raw;
        }

        return 'event';
    }

    /**
     * The day the reading is taken as of, or null for no cutoff.
     *
     * The value is ignored when it is not a real `Y-m-d` day: a filter never
     * errors (the master plan's R19).
     */
    private function resolveAsOf(Request $request): ?CarbonInterface
    {
        $raw = $request->query('as_of');

        if (! is_string($raw) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $raw);
        } catch (Throwable) {
            return null;
        }

        if (! $date instanceof CarbonInterface || $date->format('Y-m-d') !== $raw) {
            return null;
        }

        return $date->startOfDay();
    }

    /**
     * The reports the screen lists as tabs — all three, for the Owner.
     *
     * @return list<array{key: string, title: array{id: string, en: string}}>
     */
    private function tabs(): array
    {
        $tabs = [];

        foreach (ReportRegistry::KEYS as $key) {
            $tabs[] = ['key' => $key, 'title' => ReportRegistry::title($key)];
        }

        return $tabs;
    }

    /**
     * The live events the event filter offers.
     *
     * The select is a list of the events there are, ordered by name: an id
     * typed by hand is not a filter anyone can use.
     *
     * @return Collection<int, Event>
     */
    private function eventOptions(string $key): Collection
    {
        if (! in_array($key, ['vendor', 'budgeting'], true)) {
            return new Collection;
        }

        return Event::query()
            ->orderBy('nama_event')
            ->orderBy('id')
            ->get(['id', 'nama_event']);
    }

    /**
     * The Indonesian long month names, keyed by the English month number.
     *
     * The same map the operational report screen carries: `date('m')` returns
     * `01`–`12`, so the map is keyed that way and the view needs no locale
     * extension.
     *
     * @return array<string, string>
     */
    private function monthLabels(): array
    {
        return [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];
    }
}
