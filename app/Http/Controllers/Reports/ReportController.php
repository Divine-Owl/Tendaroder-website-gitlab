<?php

namespace App\Http\Controllers\Reports;

use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Data\BudgetingReport;
use App\Http\Controllers\Reports\Data\CsvExport;
use App\Http\Controllers\Reports\Data\EventReport;
use App\Http\Controllers\Reports\Data\ReportFilters;
use App\Http\Controllers\Reports\Data\ReportRegistry;
use App\Http\Controllers\Reports\Data\Rupiah;
use App\Http\Controllers\Reports\Data\VendorReport;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The operational reports (concept/08-reports-audit.md:26-36,
 * concept/pages/reports.md:1-44).
 *
 * One route serves the three reports and the report is a query parameter:
 * `?report=event|vendor|budgeting`. The controller resolves the report,
 * authorises the module it reads, resolves the filters and hands the reading
 * to the shell view.
 *
 * The surface's door is the Laporan toggle, not the report's own module read
 * (concept/02-roles-permissions.md:89): a Staff may open `/reports` only when
 * the toggle — `izin_modul['laporan']['read']` — is granted, default off,
 * while each report is still gated on its own module read. The comparison
 * keeps the dual gate: the toggle is the entry, the module read is the
 * content.
 *
 * The screen writes nothing and audits nothing: a report is a GET that
 * reads. The only row this phase ever writes is a CSV export's, and that
 * route arrives with the export itself.
 */
class ReportController extends Controller
{
    /**
     * The copy the surface's own state carries, keyed by the sentence it
     * needs. The report's own titles live in `ReportRegistry`.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The account is admitted to the surface — the toggle is open — but
        // no module's read opens a report: the sentence names it, the view
        // garners it without a 403.
        'noReport' => [
            'id' => 'Anda dapat membuka laporan, tetapi tidak ada modul yang dapat dibaca.',
            'en' => 'You can open the reports surface, but no module is readable.',
        ],
    ];

    /**
     * The reports that offer the live-event filter.
     *
     * The event report has no event filter — it lists the events — so the
     * select of events is built only for the reports that use it.
     *
     * @var list<string>
     */
    private const REPORTS_WITH_EVENT_FILTER = ['vendor', 'budgeting'];

    /**
     * The report the request names.
     *
     * An unknown key is not a report at all, so the screen shows its
     * default — the first report the account may read. A known key the
     * account may not read is refused by the gate below, never replaced by
     * another report: a fallback would let a crafted URL look as if it
     * worked.
     */
    public function index(Request $request): View|JsonResponse
    {
        [$key, $filters] = $this->resolve($request);

        // The account is admitted to the surface by the toggle, but no
        // module's read opens a report: the view names that state rather
        // than the door becoming a 403, which is what the door's purpose
        // would evade.
        $noReport = $key === null;

        // A fragment request (the filter form's in-place navigation) asks for
        // the report body alone. The same builder and the same data the full
        // screen passes render the partial, so the swap shows the filtered
        // report and nothing else.
        if ($request->wantsJson() && ! $noReport) {
            return response()->json([
                'html' => view('reports.'.$key, [
                    'report' => $key,
                    'filters' => $filters,
                    'builder' => ReportRegistry::make($key, $filters),
                    'rupiah' => fn (int $amount): string => Rupiah::format($amount),
                    'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
                    'monthLabels' => $this->monthLabels(),
                    'eventOptions' => $this->eventOptions($key),
                ])->render(),
            ]);
        }

        return view('reports.index', [
            'report' => $noReport ? null : $key,
            'title' => $noReport ? self::COPY['noReport'] : ReportRegistry::title($key),
            'tabs' => $this->tabs($request->user()),
            'filters' => $noReport ? null : $filters,
            'noReport' => $noReport,
            'builder' => $noReport ? null : ReportRegistry::make($key, $filters),
            // The export controls are part of the report this account may read;
            // when the table is empty they are empty too. The view's partial
            // reads them as named vars (`$printUrl`, `$csvUrls`, `$pdfUrl`),
            // so they are spread into the view data, not nested.
            ...($noReport ? [] : $this->controls($key, $filters)),
            // The one home of the money format and of the percentage
            // format: the view never renders a figure by hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'monthLabels' => $this->monthLabels(),
            'eventOptions' => $noReport ? new Collection : $this->eventOptions($key),
        ]);
    }

    /**
     * The print view of the report the query string names.
     *
     * The print view is the screen without the screen: the same rows, the
     * same figures, the whole filtered set rather than one page, and a
     * stylesheet of its own so the page prints where the asset build is
     * absent. It writes nothing — not even an audit row, because a GET
     * that wrote on every print preview would flood an immutable record.
     */
    public function printView(Request $request): View
    {
        [$key, $filters] = $this->resolve($request);

        if ($key === null) {
            // The account has the toggle, but no module opens a report:
            // the surface is open to it, the screen is not, and the door
            // closes on it here instead of the print view throwing.
            abort(403);
        }

        $builder = ReportRegistry::make($key, $filters);

        return view('reports.print', [
            'title' => ReportRegistry::title($key),
            'report' => $key,
            // The PDF flag is the Owner's alone: the operational route
            // ignores it, so a capability the matrix does not grant is not
            // silently honoured.
            'pdf' => false,
            'owner' => false,
            // The operational reading has no cutoff: it is live.
            'asOf' => null,
            'body' => 'reports.partials.print-'.$key,
            'builder' => $builder,
            'filters' => $filters,
            'count' => $this->count($key, $builder),
            'eventName' => $this->eventName($filters->event),
            'backUrl' => route('reports.index', $filters->toQueryString()),
            ...$this->controls($key, $filters),
            // The one home of the money format and of the percentage
            // format: the view never renders a figure by hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'signedRupiah' => fn (int $amount): string => Rupiah::signed($amount),
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'monthLabels' => $this->monthLabels(),
        ]);
    }

    /**
     * The CSV export of the report the query string names.
     *
     * The export is the whole filtered set, never one page, and it is
     * exactly what the screen shows. It writes one `ekspor` audit row,
     * before the stream starts: a stream that aborted early would leave no
     * record at all.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        [$key, $filters] = $this->resolve($request);

        if ($key === null) {
            // No module opens a report: the stream is empty from the
            // start, so the door closes here rather than through an
            // export of nothing.
            abort(403);
        }

        $builder = ReportRegistry::make($key, $filters);

        $section = null;
        $entity = 'event';

        if ($key === 'vendor') {
            // One file holds one table, so the vendor report has two
            // exports. An unknown section serves the register: a filter
            // never errors.
            $section = $request->query('section') === 'relations' ? 'relations' : 'vendors';
            $entity = 'vendor';

            $export = $section === 'relations'
                ? CsvExport::vendorRelations($builder)
                : CsvExport::vendorRegister($builder);
        } elseif ($key === 'budgeting') {
            $entity = 'budget';
            $export = CsvExport::budgeting($builder);
        } else {
            $export = CsvExport::event($builder);
        }

        $payload = ['laporan' => $key];

        if ($section !== null) {
            $payload['seksi'] = $section;
        }

        $payload['format'] = 'csv';
        $payload['filter'] = $this->auditFilter($filters);
        $payload['baris'] = $export->count;

        AuditLogger::record($request->user(), 'ekspor', $entity, null, null, $payload);

        return $export->response();
    }

    /**
     * The export controls of the screen and of the print view.
     *
     * The links carry the current filters, so an export is the report the
     * reader was looking at. The PDF is the Owner's alone: the operational
     * screen never offers a capability the matrix does not grant.
     *
     * @return array{printUrl: string, csvUrls: list<array{label: string, url: string}>, pdfUrl: ?string}
     */
    private function controls(string $key, ReportFilters $filters): array
    {
        $parameters = $filters->toQueryString();

        $csvUrls = $key === 'vendor'
            ? [
                [
                    'label' => 'csv_vendor',
                    'url' => route('reports.export.csv', [...$parameters, 'section' => 'vendors']),
                ],
                [
                    'label' => 'csv_relations',
                    'url' => route('reports.export.csv', [...$parameters, 'section' => 'relations']),
                ],
            ]
            : [
                [
                    'label' => 'csv',
                    'url' => route('reports.export.csv', $parameters),
                ],
            ];

        return [
            'printUrl' => route('reports.print', $parameters),
            'csvUrls' => $csvUrls,
            'pdfUrl' => null,
        ];
    }

    /**
     * The applied filters, for the audit row.
     *
     * The navigation is not a filter: the report key, the page and the
     * relations page are stripped, so the payload describes what narrowed
     * the reading and nothing else.
     *
     * @return array<string, mixed>
     */
    private function auditFilter(ReportFilters $filters): array
    {
        $parameters = $filters->toQueryString();

        unset($parameters['report'], $parameters['page'], $parameters['relasi_page'], $parameters['format']);

        return $parameters;
    }

    /**
     * The report the request names and the filters it carries.
     *
     * The one resolution the screen, the print view and the CSV share: the
     * door runs before the capability checks, on the server, so the report
     * that is not covered by a toggle decode or a module read reads nothing.
     *
     * @return array{0: string|null, 1: ReportFilters}
     */
    private function resolve(Request $request): array
    {
        $user = $request->user();

        // The entry gate: the toggle is the surface's door, on the server,
        // before the key is ever decoded. An account without the toggle gets
        // a 403, on the form and on every other rule alike.
        if (! $user->reportAccess()) {
            abort(403);
        }

        $key = $this->resolveReport($request, $user);

        // The capability check is the authority, on the server, on every
        // request. A hidden tab is never the authority.
        if ($key !== null) {
            Gate::authorize('read-module', ReportRegistry::module($key));

            return [$key, ReportFilters::fromRequest($key, $request)];
        }

        // The door is open and the table isn't: the account has the toggle,
        // and no module's read admits a report. The controller owns the gate,
        // the view renders the honest state.
        return [null, ReportFilters::fromRequest(ReportRegistry::KEYS[0], $request)];
    }

    /**
     * The number of data rows the print view shows.
     *
     * The whole filtered set, never a page of it: the export is the set,
     * and a count that named one page would be a lie.
     */
    private function count(string $key, EventReport|VendorReport|BudgetingReport $builder): int
    {
        return match ($key) {
            'event' => $builder->total(),
            'vendor' => $builder->vendorsQuery()->reorder()->count(),
            'budgeting' => $builder->query()->reorder()->count(),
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
     * The report the request asks for, or the account's default.
     *
     * A null is the answer for an account that has the toggle, but may read
     * no report at all: the door is open, the table isn't, and the screen
     * names that state rather than a 403 — which is the same refusal
     * `/events` gives an account that may read no module.
     */
    private function resolveReport(Request $request, User $user): ?string
    {
        $raw = $request->query('report');

        if (is_string($raw) && in_array($raw, ReportRegistry::KEYS, true)) {
            return $raw;
        }

        return ReportRegistry::default($user);
    }

    /**
     * The reports the account may read, with their titles.
     *
     * The tab list is the screen's navigation, so it carries only the
     * reports this account may read (concept/pages/reports.md:50-51).
     *
     * @return list<array{key: string, title: array{id: string, en: string}}>
     */
    private function tabs(User $user): array
    {
        $tabs = [];

        foreach (ReportRegistry::readable($user) as $key) {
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
        if (! in_array($key, self::REPORTS_WITH_EVENT_FILTER, true)) {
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
     * `date('m')` returns `01`–`12`, so the map is keyed that way and the
     * view needs no locale extension: it sidesteps the English/Indonesian
     * month trap (`Maret`/`March`, `Mei`/`May`) with no `ext-intl`
     * dependency.
     *
     * The event register keeps the same map in its own controller. It is
     * private there and this lane does not own that file, so the map is
     * repeated here rather than the other lane's controller being edited;
     * the house's plan records the promotion of that helper as a later
     * phase's business.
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
