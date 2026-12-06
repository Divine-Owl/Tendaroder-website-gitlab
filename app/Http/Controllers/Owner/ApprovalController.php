<?php

namespace App\Http\Controllers\Owner;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Content\ContentList;
use App\Content\ContentType;
use App\Enums\BudgetEventStatus;
use App\Enums\EventVendorStatus;
use App\Enums\KontenStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreApprovalRejectionRequest;
use App\Http\Requests\Owner\StoreBudgetRejectionRequest;
use App\Http\Requests\Owner\StoreContentRejectionRequest;
use App\Models\BudgetEvent;
use App\Models\EventVendor;
use App\Models\User;
use App\Support\Rupiah;
use App\Support\SessionNotice;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The Owner's approval centre (concept/08-reports-audit.md:72-94,
 * concept/pages/owner-approvals.md).
 *
 * The screen is the Owner's alone, and the gate is `approve` rather than a
 * module capability: the Owner holds Vendor read and not write, yet is the
 * only account that may decide (concept/02-roles-permissions.md:88). Asking
 * for a capability here would either refuse the Owner or admit a Manager who
 * holds the Vendor module's write, so the gate stands alone — on the screen
 * and on both POSTs alike, because a hidden control is never the authority.
 *
 * Phase 3 builds the vendor-cooperation queue. Phase 4 extends **this**
 * controller with the budget queue rather than creating a second one, and
 * Phase 5 adds the content queue beside it.
 */
class ApprovalController extends Controller
{
    /**
     * The rows a queue page holds — the house's register density.
     */
    private const PER_PAGE = 25;

    /**
     * The tone of the status chips — the `--forest` and `--rust` of the
     * locked palette, the neutral ink the rows waiting for the decision and
     * the draft (concept/11-ui-visual-direction.md:263-265).
     *
     * @var array<string, string>
     */
    private const STATUS_TONES = [
        KontenStatus::Draf->value => 'text-ink-70',
        KontenStatus::Menunggu->value => 'text-ink-70',
        KontenStatus::Disetujui->value => 'text-forest',
        KontenStatus::Ditolak->value => 'text-rust',
    ];

    /**
     * The Owner's approval centre: the relations, the budgets and the content
     * proposals waiting for a decision.
     *
     * The queue is read oldest first: a queue is first in, first out, so the
     * longest-waiting relation is first — the opposite of the vendor
     * register's directory order. `updated_at` rather than `created_at`,
     * because a relation re-opened by an edit is waiting again, from now.
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('approve');

        // The type the content queue filters by: the queue carries the pending
        // rows only.
        $type = ContentType::typeFilter(
            $request->query('jenis', $request->query('jenis_konten', '')),
        );

        $queue = EventVendor::query()
            ->where('status_vendor', EventVendorStatus::MenungguPersetujuan)
            ->with(['vendor', 'event', 'need'])
            ->orderBy('updated_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // The budget queue beside the vendor one. Its own page name, because the
        // two queues share the screen and a shared `page` would move both at
        // once.
        $budgetQueue = BudgetEvent::query()
            ->where('status_budget', BudgetEventStatus::MenungguPersetujuan)
            ->with('event')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'budget_page')
            ->withQueryString();

        // The content queue beside the budget one. The pending rows of the types
        // the phase governs — newest first — and the type filter keeps the
        // Marketing's SEO backlog apart from the catalogue and the gallery (the
        // placeholders carry no row, so they carry nothing to the queue).
        $contentQueue = ContentList::pending($type)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'content_page')
            ->withQueryString();

        // A fragment request (the content type filter's in-place navigation)
        // asks for the content queue alone. The queue is the only surface the
        // filter narrows; the vendor and budget queues are untouched by it, so
        // only the content list swaps.
        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('owner.partials.content-queue-results', [
                    'contentQueue' => $contentQueue,
                    'statusTones' => self::STATUS_TONES,
                    'authorNames' => $this->authorNames($contentQueue->getCollection()),
                ])->render(),
            ]);
        }

        return view('owner.approvals', [
            'queue' => $queue,
            'budgetQueue' => $budgetQueue,
            'contentQueue' => $contentQueue,
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            // The type filter the content queue carries, its own page, its own
            // status tones and the authors the queue's rows carry.
            'types' => ContentType::proposed(),
            'jenis' => $type,
            'statusTones' => self::STATUS_TONES,
            'authorNames' => $this->authorNames($contentQueue->getCollection()),
            'reasonEnglish' => StoreContentRejectionRequest::englishMessages(
                session(StoreContentRejectionRequest::FAILURE_KEYS, []),
            ),
            'notice' => SessionNotice::current(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL),
        ]);
    }

    /**
     * Approve a vendor relation.
     *
     * The status, the frozen snapshot and the audit row commit together or
     * not at all: an approval that was never audited, or a snapshot without
     * its status, is exactly what the append-only trail exists to prevent.
     *
     * A relation that was already decided is a no-op: the Owner's second
     * click changes nothing and says so in both languages.
     */
    public function approve(EventVendor $eventVendor): RedirectResponse
    {
        Gate::authorize('approve');

        if (! $eventVendor->status_vendor->isPending()) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $eventVendor): void {
            $before = $eventVendor->auditPayload();

            $eventVendor->status_vendor = EventVendorStatus::Disetujui;
            $eventVendor->save();

            // The snapshot is written only on approval, inside the approving
            // transaction: it is the state as it stood at the approval.
            ApprovalSnapshotRecorder::record(
                $actor,
                'event_vendor',
                $eventVendor->id,
                $this->frozenPayload($eventVendor),
            );

            AuditLogger::record($actor, 'setujui', 'vendor', $eventVendor->id, $before, $eventVendor->auditPayload());
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * Reject a vendor relation, with an optional reason.
     *
     * A rejection freezes nothing: there is no approved state to freeze, the
     * record was refused, and the reason lives in the relation and in the
     * audit row.
     */
    public function reject(StoreApprovalRejectionRequest $request, EventVendor $eventVendor): RedirectResponse
    {
        Gate::authorize('approve');

        if (! $eventVendor->status_vendor->isPending()) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $actor = Auth::user();

        $reason = $request->validated('alasan_penolakan');
        $reason = is_string($reason) ? trim($reason) : null;
        // An empty string is "no reason", not a second shape of it.
        $reason = $reason === '' ? null : $reason;

        DB::transaction(function () use ($actor, $eventVendor, $reason): void {
            $before = $eventVendor->auditPayload();

            $eventVendor->status_vendor = EventVendorStatus::Ditolak;
            $eventVendor->alasan_penolakan = $reason;
            $eventVendor->save();

            $after = $eventVendor->auditPayload();

            // The reason is carried by the rejection row, and only when there
            // was one to carry.
            if ($reason !== null) {
                $after['alasan_penolakan'] = $reason;
            }

            AuditLogger::record($actor, 'tolak', 'vendor', $eventVendor->id, $before, $after);
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * Approve a budget line.
     *
     * The status, the frozen snapshot and the audit row commit together or
     * not at all: an approval that was never audited, or a snapshot without
     * its status, is exactly what the append-only trail exists to prevent.
     *
     * A line that was already decided is a no-op: the Owner's second click
     * changes nothing and says so in both languages.
     *
     * This controller's budget queue is Phase 4's, and the snapshot it writes
     * is Phase 3's recorder.
     */
    public function budgetApprove(BudgetEvent $budget): RedirectResponse
    {
        Gate::authorize('approve');

        // A stale tab decides nothing: the line is no longer waiting, and a
        // second snapshot would freeze the same approval twice. One rule for
        // all three queues — a redirect, the bilingual notice, no write.
        if ($budget->status_budget !== BudgetEventStatus::MenungguPersetujuan) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $budget->loadMissing('event');
        $actor = Auth::user();

        DB::transaction(function () use ($actor, $budget): void {
            $before = $this->decisionPayload($budget);

            $budget->status_budget = BudgetEventStatus::Disetujui;
            $budget->catatan_penolakan = null;
            $budget->save();

            // Phase 3's single write path: the figures are frozen at this
            // moment and no later expense moves them.
            ApprovalSnapshotRecorder::record(
                $actor,
                'budget',
                $budget->id,
                $this->frozenBudgetPayload($budget),
            );

            AuditLogger::record(
                $actor,
                'setujui',
                'budget',
                $budget->id,
                $before,
                $this->decisionPayload($budget),
            );
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * Reject a budget line, with a required reason.
     *
     * A rejection freezes nothing: there is no approved state to freeze, the
     * record was refused, and the reason lives in the line and in the audit
     * row.
     */
    public function budgetReject(StoreBudgetRejectionRequest $request, BudgetEvent $budget): RedirectResponse
    {
        Gate::authorize('approve');

        // One rule for all three queues — a redirect, the bilingual notice,
        // no write.
        if ($budget->status_budget !== BudgetEventStatus::MenungguPersetujuan) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $budget->loadMissing('event');
        $actor = Auth::user();
        $reason = trim((string) $request->input('catatan_penolakan'));

        DB::transaction(function () use ($actor, $budget, $reason): void {
            $before = $this->decisionPayload($budget);

            $budget->status_budget = BudgetEventStatus::Ditolak;
            $budget->catatan_penolakan = $reason;
            $budget->save();

            // No snapshot: a refused line has nothing to freeze. The reason
            // lives in the line and in this row.
            AuditLogger::record(
                $actor,
                'tolak',
                'budget',
                $budget->id,
                $before,
                $this->decisionPayload($budget),
            );
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * Approve a content proposal.
     *
     * The status, the approval fields and the audit row commit together or
     * not at all: the approval that was never audited, or the snapshot without
     * its decision, is exactly what the append-only trail exists to prevent.
     *
     * The row's status, the approver and the approval time are the proposal
     * flow's columns: written by the controller, never by the payload. A row
     * that has no decision is a no-op: the Owner's second click changes
     * nothing and says so in both languages.
     */
    public function contentApprove(string $type, int $id): RedirectResponse
    {
        Gate::authorize('approve');

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null || $resolver['model'] !== ContentType::model($type)) {
            abort(404);
        }

        $row = $resolver['row'];

        // A stale row decides nothing: the row is no longer waiting, and a
        // second snapshot would freeze the same approval twice. One rule for
        // all three queues — a redirect, the bilingual notice, no write.
        if ($row->status !== KontenStatus::Menunggu) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $type, $row): void {
            $before = $this->auditValues($type, $row);

            $row->setAttribute('status', KontenStatus::Disetujui);
            $row->setAttribute('disetujui_oleh', $actor->getKey());
            $row->setAttribute('disetujui_pada', now());
            $row->save();

            // Phase 3's single write path: the row's type and its table are
            // frozen at this moment.
            ApprovalSnapshotRecorder::record(
                $actor,
                'content',
                $row->id,
                ContentType::snapshotPayload($type, $row->id),
            );

            AuditLogger::record(
                $actor,
                'setujui',
                'konten',
                $row->id,
                $before,
                $this->approvalPayload($type, $row, $actor),
            );
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * Reject a content proposal, with a required reason.
     *
     * A rejection freezes nothing: there is no approved state to freeze, the
     * record was refused, and the reason lives in the row and in the audit
     * row.
     *
     * The reason is the request's business — the required rule, the min and
     * the max, the bilingual copy and the refusal redirect all live in
     * StoreContentRejectionRequest, so the controller only decides the row,
     * with the status the queue holds.
     */
    public function contentReject(StoreContentRejectionRequest $request, string $type, int $id): RedirectResponse
    {
        Gate::authorize('approve');

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null || $resolver['model'] !== ContentType::model($type)) {
            abort(404);
        }

        $row = $resolver['row'];

        // One rule for all three queues — a redirect, the bilingual notice,
        // no write.
        if ($row->status !== KontenStatus::Menunggu) {
            SessionNotice::flash(SessionNotice::KEPUTUSAN_SUDAH_DIAMBIL);

            return redirect()->route('owner.approvals.index');
        }

        $actor = Auth::user();
        // The reason the validation passed — the required rule refuses the
        // ones that carry the row back to the queue rather than closing it
        // (`one character`, `five thousand`), and the request's own bilingual
        // copy answers the refusal: the queue renders the Indonesian line and
        // its English companion, so the failed rules never leave the screen
        // wordless.
        $reason = trim($request->validated('alasan_penolakan'));

        DB::transaction(function () use ($actor, $type, $row, $reason): void {
            $before = $this->auditValues($type, $row);

            $row->setAttribute('status', KontenStatus::Ditolak);
            $row->setAttribute('catatan_penolakan', $reason);
            $row->save();

            // No snapshot: a refused row has nothing to freeze. The reason
            // lives in the row and in this audit row.
            AuditLogger::record(
                $actor,
                'tolak',
                'konten',
                $row->id,
                $before,
                $this->rejectionPayload($type, $row, $reason),
            );
        });

        return redirect()->route('owner.approvals.index');
    }

    /**
     * The pending rows of the content queue: the types the phase governs, all
     * of them waiting for the Owner's decision, and the placeholders carry
     * no row, so they carry nothing to the queue.
     */
    private function contentQueueQuery(?string $type = null): Builder
    {
        // The one home of the union: the proposal's row lands on the row's own
        // table and the `menunggu` status narrows the rows (the kinds the
        // Konten_Situs rows carry are narrowed by the type).
        return ContentList::pending($type);
    }

    /**
     * The rows the queue derives their authors from, keyed by the author's id.
     *
     * @param  Collection|array<int, mixed>  $rows
     * @return array<int, string>
     */
    private function authorNames(mixed $rows): array
    {
        if ($rows === null || (is_iterable($rows) && $rows->count() === 0)) {
            return [];
        }

        $ids = $rows->pluck('penulis_id')->filter()->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->pluck('nama', 'id')->all();
    }

    /**
     * The two facts a decision moves, in the ratified order.
     *
     * The approval's own row carries no figures: the frozen numbers live in
     * the snapshot, and copying them into the audit payload would give the
     * report a second, mutable place to read them from.
     *
     * @return array<string, mixed>
     */
    private function decisionPayload(BudgetEvent $budget): array
    {
        return [
            'status_budget' => $budget->status_budget->value,
            'catatan_penolakan' => $budget->catatan_penolakan,
        ];
    }

    /**
     * The audit values of a content proposal — the row's non-secret facts.
     *
     * @return array<string, mixed>
     */
    private function auditValues(string $type, EloquentModel $row): array
    {
        $values = [];

        foreach (ContentType::auditFields($type) as $field) {
            $value = $row->{$field} ?? null;

            if ($value !== null) {
                if ($value instanceof CarbonInterface) {
                    $value = $value->toDateString();
                }

                if ($value instanceof \BackedEnum) {
                    $value = $value->value;
                }

                $values[$field] = $value;
            }
        }

        return ['jenis_konten' => $type, ...$values];
    }

    /**
     * The approval's audit payload — the status, the type and the approver.
     *
     * @return array<string, mixed>
     */
    private function approvalPayload(string $type, EloquentModel $row, $actor): array
    {
        return [
            'status' => KontenStatus::Disetujui->value,
            'jenis_konten' => $type,
            'disetujui_oleh' => $actor->getKey(),
        ];
    }

    /**
     * The rejection's audit payload — the status, the type and the reason.
     *
     * @return array<string, mixed>
     */
    private function rejectionPayload(string $type, EloquentModel $row, $reason): array
    {
        return [
            'status' => KontenStatus::Ditolak->value,
            'jenis_konten' => $type,
            'catatan_penolakan' => $reason,
        ];
    }

    /**
     * The line as it stood at the approval. Money stays integer; the
     * percentage is not stored, because it is derivable from `anggaran` and
     * `realisasi`.
     *
     * @return array<string, mixed>
     */
    private function frozenBudgetPayload(BudgetEvent $budget): array
    {
        $summary = BudgetSummary::ofBudget($budget);

        return [
            'id_budget' => $budget->id,
            'id_event' => $budget->event_id,
            'nama_event' => $budget->event?->nama_event,
            'tanggal_event' => $budget->event?->tanggal_event?->toDateString(),
            'nama_anggaran' => $budget->nama_anggaran,
            'kategori_biaya' => $budget->kategori_biaya,
            'anggaran' => (int) $budget->anggaran,
            'realisasi' => $summary->realisasi,
            'sisa' => $summary->sisa(),
            'status_batas' => $summary->statusBatas()->value,
        ];
    }

    /**
     * The relation as it stood at the approval, frozen.
     *
     * The payload is self-describing: it carries the names as well as the
     * ids, so the Owner's report (Phase 6) renders the vendor that was
     * approved rather than the vendor the row happens to name today
     * (concept/09-data-model.md:191).
     *
     * No money key, deliberately: the need's price and total belong to the
     * budget module's arithmetic (Phase 4), and a rupiah figure stored here
     * would smuggle the integer-rupiah rule into a phase that has nothing to
     * format. A Phase 4 reader adds the figures there rather than here.
     *
     * @return array<string, mixed>
     */
    private function frozenPayload(EventVendor $relation): array
    {
        return [
            'id_event_vendor' => $relation->id,
            'id_event' => $relation->event_id,
            'nama_event' => $relation->event?->nama_event,
            'tanggal_event' => $relation->event?->tanggal_event?->toDateString(),
            'id_vendor' => $relation->vendor_id,
            'nama_vendor' => $relation->vendor?->nama_vendor,
            'jenis_vendor' => $relation->vendor?->jenis_vendor,
            'id_kebutuhan' => $relation->kebutuhan_event_id,
            'nama_kebutuhan' => $relation->need?->nama_kebutuhan,
            'status_vendor' => EventVendorStatus::Disetujui->value,
        ];
    }
}
