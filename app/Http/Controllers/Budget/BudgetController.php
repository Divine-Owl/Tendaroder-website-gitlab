<?php

namespace App\Http\Controllers\Budget;

use App\Approvals\ApprovalSnapshotRecorder;
use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Enums\BudgetEventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StoreBudgetRequest;
use App\Http\Requests\Budget\UpdateBudgetRequest;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Budget — the budgeting module's register and its form
 * (concept/07-budgeting.md:26-45, concept/pages/budgeting.md:15-30).
 *
 * The register reads the budget lines and writes nothing: the search, the
 * event filter, the header summary and the pagination are the whole of it.
 * The gate decides who may read the module; the write capability is passed
 * to the view so the screen never asks the gate itself.
 *
 * Every write lands the line in `Menunggu Persetujuan` — forced server-side,
 * whatever the payload claims — and every mutation carries its audit row in
 * the same transaction as the line itself.
 */
class BudgetController extends Controller
{
    /**
     * The register's page size (the master plan's ruling).
     */
    private const PER_PAGE = 25;

    /**
     * The longest search term the screen accepts.
     *
     * The columns it is matched against are 255 characters wide, so a longer
     * term can never match more than its first 255 and only makes the URL
     * unwieldy.
     */
    private const MAX_SEARCH_LENGTH = 255;

    /**
     * The budget register.
     *
     * Read is authorised here, on the server, on every request: a Staff
     * account whose Manager has not granted the budgeting module gets 403,
     * not an empty list, and a hidden control is never the authority.
     *
     * The header summary covers the whole filtered set, never the page: a
     * summary that moved between page 1 and page 2 would be worse than none.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Budgeting);

        // The search is matched as a substring of the line's name, its
        // category or its event's name. A `%` or `_` in the term acts as a
        // wildcard — acceptable for a search box — and never raises an error.
        //
        // The query string may also carry `?q[]=…`, which arrives as an
        // array; a value that is not a string is no search term at all.
        // Casting it would be an array-to-string error, and the screen must
        // render.
        $rawSearch = $request->query('q', '');

        $search = is_string($rawSearch)
            ? Str::substr(trim($rawSearch), 0, self::MAX_SEARCH_LENGTH)
            : '';

        // The event filter accepts a numeric id only. A crafted value is no
        // filter at all: the register shows every line rather than failing.
        $eventId = $this->eventId($request->query('event'));

        $query = BudgetEvent::query()
            ->when($search !== '', function ($query) use ($search): void {
                // One group, so the `or` cannot escape the event filter below
                // and widen the register with it.
                $query->where(function ($query) use ($search): void {
                    $query->where('nama_anggaran', 'like', '%'.$search.'%')
                        ->orWhere('kategori_biaya', 'like', '%'.$search.'%')
                        ->orWhereHas('event', fn ($query) => $query->where('nama_event', 'like', '%'.$search.'%'));
                });
            })
            ->when($eventId !== null, fn ($query) => $query->where('event_id', $eventId));

        // The summary is taken over the whole filtered set, before the eager
        // loads and the pagination: a page's own sum would report different
        // totals on page 2 than on page 1.
        $summary = BudgetSummary::ofQuery($query);

        // Whether a refused line is among the matching ones. The summary
        // leaves it out, and the register says so — one line, in both
        // languages — so nobody reads the smaller total as an error.
        $hasRejected = (clone $query)
            ->where('status_budget', BudgetEventStatus::Ditolak->value)
            ->exists();

        $budgets = $query
            // The event of a deactivated event is still named: the line
            // belongs to it, and hiding the name would hide the line's own
            // history with it.
            ->with(['event' => fn ($query) => $query->withTrashed()])
            // The expenses are eager-loaded as well as summed: the sum is
            // null for a line without an expense, and the accessor would
            // then fire a query of its own — one per row, which is exactly
            // the N+1 the aggregate was meant to avoid. The loaded relation
            // answers it instead.
            ->with('expenses')
            ->withSum('expenses', 'jumlah')
            ->orderBy('event_id')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            // The search and the filter survive a page change: a visitor who
            // narrowed the register must not land on page 2 of the full one.
            ->withQueryString();

        return view('budget.index', [
            'budgets' => $budgets,
            'summary' => $summary,
            'events' => $this->events(),
            'search' => $search,
            'eventId' => $eventId,
            // The same gate the server answers with, so the control and the
            // rule can never disagree.
            'canWrite' => Gate::allows('write-module', Module::Budgeting),
            // One formatter for the money: the view never formats a figure by
            // hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            // One formatter for the percentage, and one home for the line's
            // own arithmetic: the view never subtracts money by hand.
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
            'lineSummary' => fn (BudgetEvent $budget): BudgetSummary => BudgetSummary::ofBudget($budget),
            'hasRejected' => $hasRejected,
            // The Manager (and the Owner) may accept a staff-submitted line
            // waiting for approval; the row offers the Setujui control only
            // when this flag is on (concept/02-roles-permissions.md).
            'canApprove' => in_array(
                $request->user()?->role()->value,
                [Role::Manager->value, Role::Owner->value],
                true,
            ),
        ]);
    }

    /**
     * Accept a staff-submitted budget line.
     *
     * The Manager reviews the line a Staff account submitted and accepts it:
     * the status, the frozen snapshot and the audit row commit together or
     * not at all — an approval never audited, or a snapshot without its
     * status, is exactly what the append-only trail exists to prevent.
     *
     * The gate is the Manager (and the Owner) alone — never a Staff account —
     * and a line already decided is a no-op.
     */
    public function approve(Request $request, BudgetEvent $budget): RedirectResponse
    {
        abort_unless(
            in_array($request->user()?->role()->value, [Role::Manager->value, Role::Owner->value], true),
            403,
        );

        // A stale row decides nothing: the line is no longer waiting, and a
        // second snapshot would freeze the same approval twice.
        if ($budget->status_budget !== BudgetEventStatus::MenungguPersetujuan) {
            return redirect()->route('budgets.index');
        }

        $budget->loadMissing('event');
        $actor = Auth::user();

        DB::transaction(function () use ($actor, $budget): void {
            $before = $this->decisionPayload($budget);

            $budget->status_budget = BudgetEventStatus::Disetujui;
            $budget->catatan_penolakan = null;
            $budget->save();

            // The snapshot freezes the figures as they stood at the approval.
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

        // The house redirects silently: the updated register is the
        // confirmation.
        return redirect()->route('budgets.index');
    }

    /**
     * Show the budget-creation form.
     *
     * A new line always awaits the Owner, so the screen offers no status at
     * all: the server would refuse one.
     */
    public function create(Request $request): View
    {
        Gate::authorize('write-module', Module::Budgeting);

        return view('budget.form', [
            'budget' => new BudgetEvent,
            'mode' => 'create',
            'heading' => 'Tambah Anggaran',
            'headingEnglish' => 'Add budget',
            'submitLabel' => 'Simpan',
            'formAction' => route('budgets.store'),
            // The event the screen was opened for, when there is a live one.
            'seedEventId' => $this->seedEventId($request->query('event')),
            'events' => $this->events(),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StoreBudgetRequest::englishMessages(session(StoreBudgetRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the budget the request describes.
     *
     * The request has already authorised the write. The budget row and the
     * audit row that records its creation commit together or not at all: a
     * line that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor): void {
            $budget = BudgetEvent::create([
                'event_id' => (int) $request->input('event_id'),
                'nama_anggaran' => (string) $request->input('nama_anggaran'),
                'kategori_biaya' => (string) $request->input('kategori_biaya'),
                'anggaran' => (int) $request->input('anggaran'),
                'keterangan' => $request->input('keterangan'),
                // Forced server-side: a new line always awaits the Owner, so
                // a crafted payload cannot start it approved.
                'status_budget' => BudgetEventStatus::MenungguPersetujuan,
                'catatan_penolakan' => null,
            ]);

            // The vocabulary is closed: a creation is `buat` on the `budget`
            // entity, the actor is the signed-in account, and the payload
            // holds the line's own facts.
            AuditLogger::record($actor, 'buat', 'budget', $budget->id, null, $this->budgetPayload($budget));
        });

        // The house redirects silently: the updated register is the
        // confirmation.
        return redirect()->route('budgets.index');
    }

    /**
     * Show the budget-edit form.
     *
     * The screen is write-only: a read-only account gets 403 here, not a
     * hidden button.
     */
    public function edit(BudgetEvent $budget): View
    {
        Gate::authorize('write-module', Module::Budgeting);

        return view('budget.form', [
            'budget' => $budget,
            'mode' => 'edit',
            'heading' => 'Ubah Anggaran',
            'headingEnglish' => 'Edit budget',
            'submitLabel' => 'Simpan',
            'formAction' => route('budgets.update', $budget),
            // The line's own event: the screen edits a line's fields, never
            // its parent.
            'seedEventId' => $budget->event_id,
            'events' => $this->events(),
            'english' => UpdateBudgetRequest::englishMessages(session(UpdateBudgetRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The request has already authorised the write. The change and its audit
     * row commit together or not at all — a change that was never audited is
     * what the audit log exists to prevent.
     */
    public function update(UpdateBudgetRequest $request, BudgetEvent $budget): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $budget): void {
            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            $before = $this->budgetPayload($budget);

            $budget->fill([
                'event_id' => (int) $request->input('event_id'),
                'nama_anggaran' => (string) $request->input('nama_anggaran'),
                'kategori_biaya' => (string) $request->input('kategori_biaya'),
                'anggaran' => (int) $request->input('anggaran'),
                'keterangan' => $request->input('keterangan'),
                // One uniform rule, whatever the status was: an edited line
                // returns to the Owner and the rejection reason it carried
                // is gone.
                'status_budget' => BudgetEventStatus::MenungguPersetujuan,
                'catatan_penolakan' => null,
            ])->save();

            AuditLogger::record($actor, 'ubah', 'budget', $budget->id, $before, $this->budgetPayload($budget));
        });

        return redirect()->route('budgets.index');
    }

    /**
     * Deactivate the budget line.
     *
     * The model soft-deletes, so the row and the audit trail keep their
     * referent. The deactivation needs no confirmation screen — the
     * specification asks for one on the event delete only — so a plain POST
     * is enough.
     */
    public function destroy(BudgetEvent $budget): RedirectResponse
    {
        Gate::authorize('write-module', Module::Budgeting);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $budget): void {
            // The values as they were, captured before the delete, so the
            // line's row carries the real before state.
            $before = $this->budgetPayload($budget);

            $budget->delete();

            AuditLogger::record($actor, 'hapus', 'budget', $budget->id, $before, null);
        });

        // The house redirects silently: the row's disappearance is the
        // feedback, as with the create and the edit.
        return redirect()->route('budgets.index');
    }

    /**
     * The two facts a decision moves, in the ratified order.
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
     * The facts of a budget line, in the ratified order.
     *
     * The payload is the before/after state of an audit row: the money is an
     * integer, the status is its database value and the linked event is the
     * integer id.
     *
     * @return array<string, mixed>
     */
    private function budgetPayload(BudgetEvent $budget): array
    {
        return [
            'id_budget' => $budget->id,
            'id_event' => $budget->event_id,
            'nama_anggaran' => $budget->nama_anggaran,
            'kategori_biaya' => $budget->kategori_biaya,
            'anggaran' => $budget->anggaran,
            'keterangan' => $budget->keterangan,
            'status_budget' => $budget->status_budget->value,
            'catatan_penolakan' => $budget->catatan_penolakan,
        ];
    }

    /**
     * The live events the filter and the form offer, ordered by name.
     *
     * A deactivated event is not offered: its day can never be opened, so a
     * line may not hang off it either.
     *
     * @return Collection<int, Event>
     */
    private function events(): Collection
    {
        return Event::query()->orderBy('nama_event')->get();
    }

    /**
     * The event id the query string names, or null.
     *
     * Only a numeric value is an id: a crafted `?event=wat` is no filter at
     * all, and the register shows every line rather than failing.
     */
    private function eventId(mixed $raw): ?int
    {
        if (! is_string($raw) && ! is_int($raw)) {
            return null;
        }

        $id = filter_var($raw, FILTER_VALIDATE_INT);

        return $id === false ? null : $id;
    }

    /**
     * The event the creation screen opens for, or null.
     *
     * The id is kept only when a live event carries it: a deactivated or an
     * unknown event seeds nothing, and the visitor chooses one.
     */
    private function seedEventId(mixed $raw): ?int
    {
        $eventId = $this->eventId($raw);

        if ($eventId === null) {
            return null;
        }

        return Event::query()->whereKey($eventId)->exists() ? $eventId : null;
    }
}
