<?php

namespace App\Http\Controllers\Reports;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Data\AuditLogFilters;
use App\Http\Controllers\Reports\Data\AuditLogReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Owner's audit log (concept/08-reports-audit.md:96-115,
 * concept/pages/owner-audit.md).
 *
 * The screen is the Owner's alone. The module capability cannot express it —
 * it grants `read` to the Manager, the Staff, the Owner and the Web Manager
 * alike — so the guard is the role itself, on the server, on every request.
 * The Web Manager's own audit list is Phase 7's `/admin/audit`: the two
 * screens answer two different questions, and this one refuses it.
 *
 * Nothing here writes: no audit row, no transaction, no edit and no delete.
 * The log is read-only by construction — the route has no other verb — and
 * the database's own `INSERT`-only grant is Phase 7's work.
 */
class AuditLogController extends Controller
{
    /**
     * The screen's bilingual copy.
     *
     * One map, one rule key per line, Indonesian first and English beneath.
     * The view reads the line it needs and never compares a message string.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => ['id' => 'Laporan Audit', 'en' => 'Audit log'],
        'back' => ['id' => 'Kembali ke laporan Owner', 'en' => 'Back to the Owner reports'],
        'append_only' => [
            'id' => 'Catatan ini tidak dapat diubah atau dihapus.',
            'en' => 'This log cannot be altered or deleted.',
        ],
        'apply' => ['id' => 'Terapkan', 'en' => 'Apply'],
        'reset' => ['id' => 'Reset', 'en' => 'Reset'],
        'empty' => ['id' => 'Belum ada catatan audit.', 'en' => 'No audit records yet.'],
        'empty_filtered' => [
            'id' => 'Tidak ada catatan pada filter ini.',
            'en' => 'No records for this filter.',
        ],
        'no_page' => ['id' => 'Halaman ini tidak ada.', 'en' => 'This page does not exist.'],
        'last_page' => ['id' => 'Halaman terakhir', 'en' => 'Last page'],
    ];

    /**
     * The log, filtered and paginated.
     */
    public function index(Request $request): View|JsonResponse
    {
        // The guard runs first, on the server, on every request: a hidden
        // control is never the authority.
        abort_unless($request->user()?->role() === Role::Owner, 403);

        $filters = AuditLogFilters::fromRequest($request);

        $report = new AuditLogReport($filters);

        // The filters travel with the pagination links, so a visitor who
        // narrowed the log does not land on page 2 of the unfiltered one.
        $rows = $report->rows();
        $paginator = $rows->appends($filters->toQueryString());

        $data = [
            'rows' => $rows,
            'paginator' => $paginator,
            'filters' => $filters,
            'actors' => $report->actors(),
            'actionLabels' => AuditLogReport::ACTION_LABELS,
            'entityLabels' => AuditLogReport::ENTITY_LABELS,
            'roleLabels' => AuditLogReport::ROLE_LABELS,
            'monthLabels' => $this->monthLabels(),
            'copy' => self::COPY,
        ];

        // A fragment request (the filter form's in-place navigation) asks for
        // the results block alone: the same rows, labels and copy the full
        // screen passes render the partial.
        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('reports.partials.audit-results', $data)->render(),
            ]);
        }

        return view('reports.audit', $data);
    }

    /**
     * The Indonesian long month names, keyed by the English month number.
     *
     * `date('m')` returns `01`–`12`, so the map is keyed that way and the
     * view needs no locale extension: it sidesteps the English/Indonesian
     * month trap (`Maret`/`March`, `Mei`/`May`) with no `ext-intl`
     * dependency.
     *
     * The event register and the report screens keep the same map in their
     * own controllers. It is private there and this lane does not own those
     * files, so the map is repeated here rather than another lane's
     * controller being edited.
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
