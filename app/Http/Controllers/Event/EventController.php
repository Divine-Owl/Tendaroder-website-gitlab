<?php

namespace App\Http\Controllers\Event;

use App\Audit\AuditLogger;
use App\Budget\BudgetSummary;
use App\Enums\BudgetEventStatus;
use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\StoreKebutuhanRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Requests\Event\UpdateKebutuhanRequest;
use App\Models\AuditLog;
use App\Models\BudgetEvent;
use App\Models\Event;
use App\Models\KebutuhanEvent;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Event — the operational module's entry screen
 * (concept/05-event-management.md:25-35).
 *
 * The list reads the event table and writes nothing: the search, the status
 * filter and the pagination are the whole of it. The gate decides who may read
 * the module; the write capability is passed to the view so the screen never
 * asks the gate itself.
 */
class EventController extends Controller
{
    /**
     * The list's page size (the master plan's ruling).
     */
    private const PER_PAGE = 25;

    /**
     * The longest search term the screen accepts.
     *
     * The column it is matched against is 255 characters wide, so a longer
     * term can never match more than its first 255 and only makes the URL
     * unwieldy.
     */
    private const MAX_SEARCH_LENGTH = 255;

    /**
     * The tabs the detail screen serves, in the order it renders them.
     *
     * The tabs are server-rendered links carrying a `tab` query parameter —
     * the app has no JavaScript framework — so the key set is the whole of the
     * routing rule and an unknown value is not a tab at all.
     *
     * @var list<string>
     */
    private const TABS = ['kebutuhan', 'vendor', 'anggaran'];

    /**
     * The tab the detail opens on.
     *
     * Kebutuhan is the only tab with content in Phase 2, so it is the default
     * and the fallback for an unknown `tab` value.
     */
    private const DEFAULT_TAB = 'kebutuhan';

    /**
     * The status field's key inside an audit row's before/after payload.
     *
     * The status history is the event's own `ubah` rows read back; a need's
     * `ubah` row carries no such key, so comparing it tells a status change
     * from an ordinary field edit.
     */
    private const STATUS_KEY = 'status_event';

    /**
     * The event list.
     *
     * Read is authorised here, on the server, on every request: a Staff
     * account whose Manager has not granted the event module gets 403, not an
     * empty list, and a hidden control is never the authority.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Event);

        // The search is matched as a substring of the name or the location.
        // A `%` or `_` in the term acts as a wildcard — acceptable for a
        // search box — and never raises an error.
        //
        // The query string may also carry `?q[]=…`, which arrives as an array;
        // a value that is not a string is no search term at all. Casting it
        // would be an array-to-string error, and the screen must render.
        $rawSearch = $request->query('q', '');

        $search = is_string($rawSearch)
            ? Str::substr(trim($rawSearch), 0, self::MAX_SEARCH_LENGTH)
            : '';

        // `tryFrom` resolves a known status and yields null for anything else,
        // so a crafted `?status=wat` widens the list instead of failing it.
        // A non-string value, `?status[]=…`, is unknown in the same way.
        $rawStatus = $request->query('status', '');

        $status = is_string($rawStatus) ? EventStatus::tryFrom($rawStatus) : null;

        $events = Event::query()
            ->when($search !== '', function ($query) use ($search): void {
                // One group, so the `or` cannot escape the rest of the query
                // and widen the status filter with it.
                $query->where(function ($query) use ($search): void {
                    $query->where('nama_event', 'like', '%'.$search.'%')
                        ->orWhere('lokasi', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== null, fn ($query) => $query->where('status_event', $status))
            // Chronological, then by id: the register reads as a calendar and
            // two events on one date keep a stable order across pages.
            ->orderBy('tanggal_event')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            // The search and the filter survive a page change: a visitor who
            // narrowed the list must not land on page 2 of the full register.
            ->withQueryString();

        return view('event.index', [
            'events' => $events,
            // The same gate the server answers with, so the control and the
            // rule can never disagree.
            'canWrite' => Gate::allows('write-module', Module::Event),
            'search' => $search,
            'status' => $status,
            'monthLabels' => $this->monthLabels(),
        ]);
    }

    /**
     * The event detail — the information, the three tabs and the history.
     *
     * Read is authorised on the server like the list's: a Staff account
     * without the event module gets 403, never an empty screen. The tabs are
     * server-rendered: the page renders the section the `tab` query parameter
     * names, and an unknown value falls back to Kebutuhan rather than failing.
     *
     * The status history is the event's own `ubah` audit rows read back — no
     * second table — filtered to the rows where the status actually moved, so
     * an ordinary field edit never appears as a status change.
     */
    public function show(Request $request, Event $event): View|JsonResponse
    {
        Gate::authorize('read-module', Module::Event);

        $tab = $this->resolveTab($request->query('tab'));

        // The Anggaran tab is a budgeting screen: the page's event gate is not
        // its authority. A crafted `?tab=anggaran` without the module fails
        // closed.
        $canReadBudget = Gate::allows('read-module', Module::Budgeting);

        $budgets = null;
        $budgetSummary = null;
        $hasRejectedBudget = false;

        if ($tab === 'anggaran') {
            Gate::authorize('read-module', Module::Budgeting);

            $budgets = BudgetEvent::query()
                ->where('event_id', $event->id)
                // The ledger's expenses, in the order a ledger reads.
                ->with(['expenses' => fn ($query) => $query->orderBy('tanggal_pengeluaran')->orderBy('id')])
                // One aggregate for the whole tab: realisasi() reads it, so no
                // line and no summary is N+1.
                ->withSum('expenses', 'jumlah')
                ->orderBy('id')
                ->get();

            // The trailer: every live, non-rejected line and the live expenses
            // of those lines. A rejected line stays in the ledger above it.
            $budgetSummary = BudgetSummary::ofEvent($event);

            $hasRejectedBudget = $budgets->contains(
                static fn (BudgetEvent $budget): bool => $budget->status_budget === BudgetEventStatus::Ditolak,
            );
        }

        $needs = $event->needs()->orderBy('id')->get();

        $history = $this->statusHistory($event);

        // The tab's content is the Vendor module's; the read gate here decides
        // whether to show the tab's content or the notice that the visitor lacks
        // access.  The write gate decides whether the tab's controls appear.
        $canReadVendor = Gate::allows('read-module', Module::Vendor);

        $viewData = [
            'event' => $event,
            'needs' => $needs,
            'history' => $history,
            'actorNames' => $this->actorNames($history),
            'tab' => $tab,
            'clientName' => $event->client?->nama,
            // The same gate the server answers with, so the controls and the
            // rule can never disagree.
            'canWrite' => Gate::allows('write-module', Module::Event),
            // The list's own month map, reused: the detail renders the same
            // Indonesian long date as the register.
            'monthLabels' => $this->monthLabels(),
            // One formatter for the tab's money: the view never formats a
            // figure by hand.
            'rupiah' => fn (int $amount): string => $this->rupiah($amount),
            // The Vendor tab's data: the relation's own half, loaded once.
            'canReadVendor' => $canReadVendor,
            'canWriteVendor' => Gate::allows('write-module', Module::Vendor),
            'eventVendors' => $canReadVendor
                ? $event->eventVendors()->with(['vendor', 'need'])->orderBy('id')->get()
                : new Collection,
            'hasLiveNeeds' => $event->needs()->exists(),
            // The Anggaran tab's data: the event's own lines with their live
            // expenses, and the trailer the summary builds.
            'budgets' => $budgets,
            'budgetSummary' => $budgetSummary,
            'hasRejectedBudget' => $hasRejectedBudget,
            // The same gates the server answers with, so the controls and the
            // rule can never disagree. `canWrite` stays the event's
            // capability: it governs the event header and the needs tab, not
            // this one.
            'canReadBudget' => $canReadBudget,
            'canWriteBudget' => Gate::allows('write-module', Module::Budgeting),
            // The Manager (and the Owner) may accept a staff-submitted line
            // on its review tab; the control is offered only when the flag is
            // on (concept/02-roles-permissions.md).
            'canApprove' => in_array(
                $request->user()?->role()->value,
                [Role::Manager->value, Role::Owner->value],
                true,
            ),
            // One summary per line: the view never subtracts money by hand.
            'lineSummary' => fn (BudgetEvent $budget): BudgetSummary => BudgetSummary::ofBudget($budget),
            // The one percentage formatter, for both the lines and the
            // trailer.
            'percent' => fn (?int $tenths): string => BudgetSummary::formatPercent($tenths),
        ];

        // An in-place tab swap (the fragment helper in app.js) asks for the
        // active tab's inner HTML alone, not the whole page: it fetches with
        // an XMLHttpRequest header and a JSON accept header. Everything above —
        // the gates, the tab resolution, the per-tab reads — ran already, so
        // the fragment is guarded exactly like the full page.
        if ($request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'html' => view('event._tabs', $viewData)->render(),
            ]);
        }

        return view('event.show', $viewData);
    }

    /**
     * Show the event-creation form.
     *
     * A new event is always planned, so the screen offers the one status it
     * can hold; the server refuses any other.
     */
    public function create(): View
    {
        Gate::authorize('write-module', Module::Event);

        return view('event.form', [
            'event' => new Event,
            'mode' => 'create',
            'heading' => 'Tambah Event',
            'headingEnglish' => 'Add event',
            'submitLabel' => 'Simpan',
            'statusOptions' => [EventStatus::Direncanakan],
            'clients' => $this->clients(),
            'formAction' => route('events.store'),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StoreEventRequest::englishMessages(session(StoreEventRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the event the request describes.
     *
     * The request has already authorised the write. The event row and the
     * audit row that records its creation commit together or not at all: an
     * event that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor): void {
            $event = Event::create([
                'nama_event' => (string) $request->input('nama_event'),
                'tanggal_event' => (string) $request->input('tanggal_event'),
                'lokasi' => (string) $request->input('lokasi'),
                'deskripsi' => $request->input('deskripsi'),
                // The status is forced server-side: a new event is always
                // planned, so a crafted payload cannot start it anywhere
                // else.
                'status_event' => EventStatus::Direncanakan,
                'client_id' => $request->input('client_id'),
            ]);

            // The vocabulary is closed: a creation is `buat` on the `event`
            // entity, the actor is the signed-in account, and the payload
            // holds the six editable facts only.
            AuditLogger::record($actor, 'buat', 'event', $event->id, null, $this->eventPayload($event));
        });

        // The house redirects silently: the updated list is the confirmation.
        return redirect()->route('events.index');
    }

    /**
     * Show the event-edit form.
     *
     * The status select offers the current state and its legal successors
     * only — the same workflow rule the request enforces.
     */
    public function edit(Event $event): View
    {
        Gate::authorize('write-module', Module::Event);

        return view('event.form', [
            'event' => $event,
            'mode' => 'edit',
            'heading' => 'Ubah Event',
            'headingEnglish' => 'Edit event',
            'submitLabel' => 'Simpan',
            'statusOptions' => [$event->status_event, ...$event->status_event->nextStates()],
            'clients' => $this->clients(),
            'formAction' => route('events.update', $event),
            'english' => UpdateEventRequest::englishMessages(session(UpdateEventRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The request has already authorised the write. The change and its audit
     * row commit together or not at all — a change that was never audited is
     * what the audit log exists to prevent.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $event): void {
            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            $before = $this->eventPayload($event);

            $event->fill([
                'nama_event' => (string) $request->input('nama_event'),
                'tanggal_event' => (string) $request->input('tanggal_event'),
                'lokasi' => (string) $request->input('lokasi'),
                'deskripsi' => $request->input('deskripsi'),
                'status_event' => $request->input('status_event'),
                'client_id' => $request->input('client_id'),
            ])->save();

            // A status change is an ordinary `ubah` row: the audit vocabulary
            // has no separate action for it.
            AuditLogger::record($actor, 'ubah', 'event', $event->id, $before, $this->eventPayload($event));
        });

        return redirect()->route('events.index');
    }

    /**
     * Show the delete-confirmation screen.
     *
     * The confirmation is a screen, not a JavaScript dialog, because the app
     * has no JavaScript framework. The GET changes nothing: it names the event
     * and states what the POST will do, so a visitor who opens the screen and
     * leaves has changed nothing.
     */
    public function confirmDelete(Event $event): View
    {
        Gate::authorize('write-module', Module::Event);

        // One query: the live lines and how many live expenses hang under each. The
        // `withCount` subquery carries `Pengeluaran`'s own soft-delete scope, so a
        // deactivated expense is not counted (concept/pages/event-management.md:36-39).
        $budgetLines = $event->budgets()->withCount('expenses')->get();

        return view('event.delete', [
            'event' => $event,
            // The screen states how many needs and relations the delete
            // deactivates with the event, so the visitor sees the reach of
            // the action.
            'needsCount' => $event->needs()->count(),
            'eventVendorsCount' => $event->eventVendors()->count(),
            // The budget half of the delete's reach, in line counts and expense counts
            // — two numbers, because two kinds of row are deactivated.
            'budgetsCount' => $budgetLines->count(),
            'expensesCount' => (int) $budgetLines->sum('expenses_count'),
            'heading' => 'Hapus Event',
            'headingEnglish' => 'Delete event',
            // The list's own month map, reused: the screen names the event with
            // the same Indonesian long date the register and the detail use.
            'monthLabels' => $this->monthLabels(),
        ]);
    }

    /**
     * Deactivate the event and its needs.
     *
     * The model soft-deletes, so the rows and the audit trail keep their
     * referent. Every deactivation is a mutation, so each carries its own
     * `hapus` row: the event's, then one per need it deactivated. The closed
     * vocabulary has no `kebutuhan` entity, so a need's row is keyed by the
     * event's id and names the need in its payload — the shape the need delete
     * already uses.
     *
     * The deactivations and every audit row commit together or not at all: a
     * change that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $event): void {
            // The values as they were, captured before the delete, so the
            // event's row carries the real before state.
            $before = $this->eventPayload($event);

            // The needs include the ones already deactivated: they stay
            // deactivated and are left alone. Deleting a trashed row again
            // would only move its deletion time, and this action did not
            // deactivate it.
            $deactivated = [];

            foreach ($event->needs()->withTrashed()->orderBy('id')->get() as $need) {
                if ($need->trashed()) {
                    continue;
                }

                $deactivated[] = [$need, $this->needPayload($need)];
            }

            // A live relation of this event points at one of the needs this
            // delete deactivates, so it is marked with them
            // (concept/05-event-management.md:75-76). Captured before the
            // delete so each row's audit payload is the real prior state.
            // The eventVendors() query excludes already-deactivated relations,
            // so there is no trashed guard here.
            $relations = [];

            foreach ($event->eventVendors()->orderBy('id')->get() as $relation) {
                $relations[] = [$relation, $relation->auditPayload()];
            }

            // The budget lines and their expenses are the third kind of related data the
            // delete marks (concept/05-event-management.md:75-76). A live line's expenses
            // are only reachable through it, so they go with it. Captured before the
            // delete, so each row's payload is the real prior state.
            //
            // An already-deactivated line is not in this query — the relation's soft-delete
            // scope excludes it, so there is no `trashed()` guard here (the needs loop has
            // one, and the asymmetry is the scope's, not an omission). Its live expenses,
            // if any, were just as unreachable before this delete and stay as they are.
            //
            // The cascade is not gated on Budgeting write: the event delete is the
            // Admin Event sub-class's action, and a budget line happening to hang
            // off the event must not hand a second module's toggle the power to
            // block it.
            $budgets = [];

            foreach ($event->budgets()->with('expenses')->orderBy('id')->get() as $budget) {
                $budgets[] = [$budget, $this->budgetPayload($budget), $budget->expenses];
            }

            $event->delete();

            foreach ($deactivated as [$need]) {
                $need->delete();
            }

            // Relations are deactivated after the needs they reference, so
            // the audit log reads event → needs → relations.
            foreach ($relations as [$relation]) {
                $relation->delete();
            }

            AuditLogger::record($actor, 'hapus', 'event', $event->id, $before, null);

            foreach ($deactivated as [$need, $needBefore]) {
                AuditLogger::record($actor, 'hapus', 'event', $event->id, $needBefore, null);
            }

            // A relation is `vendor`: the closed vocabulary has no `relasi`
            // entity, and its payload's `id_event_vendor` is what tells a
            // relation row from a vendor record row (the master plan's table).
            foreach ($relations as [$relation, $relationBefore]) {
                AuditLogger::record($actor, 'hapus', 'vendor', $relation->id, $relationBefore, null);
            }

            // The budgets go last, so the log reads event → needs → relations →
            // budgets → expenses: the children are marked before their parent.
            foreach ($budgets as [$budget, , $expenses]) {
                foreach ($expenses as $expense) {
                    $expense->delete();
                }

                $budget->delete();
            }

            // A line is `budget`, keyed by its own id; an expense is `budget` too — the
            // closed vocabulary has no `pengeluaran` entity — and is keyed by its line's
            // id, with `id_pengeluaran` in the payload telling it apart from the line's
            // own row (the master plan's table).
            foreach ($budgets as [$budget, $budgetBefore, $expenses]) {
                AuditLogger::record($actor, 'hapus', 'budget', $budget->id, $budgetBefore, null);

                foreach ($expenses as $expense) {
                    AuditLogger::record($actor, 'hapus', 'budget', $expense->budget_event_id, $this->pengeluaranPayload($expense), null);
                }
            }
        });

        // The house redirects silently: the row's disappearance is the
        // feedback, as with the create and the edit.
        return redirect()->route('events.index');
    }

    /**
     * Show the add-need form of an event.
     *
     * The screen is write-only: a read-only account gets 403 here, not a
     * hidden button.
     */
    public function createKebutuhan(Event $event): View
    {
        Gate::authorize('write-module', Module::Event);

        return view('event.kebutuhan.form', [
            'event' => $event,
            'need' => new KebutuhanEvent,
            'mode' => 'create',
            'heading' => 'Tambah Kebutuhan',
            'headingEnglish' => 'Add need',
            'submitLabel' => 'Simpan',
            'formAction' => route('events.kebutuhan.store', $event),
            'english' => StoreKebutuhanRequest::englishMessages(session(StoreKebutuhanRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the need the request describes.
     *
     * The request has already authorised the write. The need row and the audit
     * row that records it commit together or not at all: a need that was never
     * audited is exactly what the audit log exists to prevent.
     */
    public function storeKebutuhan(StoreKebutuhanRequest $request, Event $event): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $event): void {
            $need = $event->needs()->create([
                'nama_kebutuhan' => (string) $request->input('nama_kebutuhan'),
                'jumlah' => (int) $request->input('jumlah'),
                'harga' => (int) $request->input('harga'),
            ]);

            // The vocabulary is closed and has no `kebutuhan` entity: the need
            // belongs to the event, so the row is `buat` on `event`, keyed by
            // the event's id, with the need named in the payload.
            AuditLogger::record($actor, 'buat', 'event', $event->id, null, $this->needPayload($need));
        });

        return $this->backToNeeds($event);
    }

    /**
     * Show the edit form of a need.
     *
     * A need is a resource of exactly one event: a crafted URL pairing this
     * event with another event's need is a resource that does not exist, so it
     * is refused with 404 rather than editing the wrong row.
     */
    public function editKebutuhan(Event $event, KebutuhanEvent $kebutuhan): View
    {
        Gate::authorize('write-module', Module::Event);

        $this->authorizeNeedBelongsToEvent($event, $kebutuhan);

        return view('event.kebutuhan.form', [
            'event' => $event,
            'need' => $kebutuhan,
            'mode' => 'edit',
            'heading' => 'Ubah Kebutuhan',
            'headingEnglish' => 'Edit need',
            'submitLabel' => 'Simpan',
            'formAction' => route('events.kebutuhan.update', [$event, $kebutuhan]),
            'english' => UpdateKebutuhanRequest::englishMessages(session(UpdateKebutuhanRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes to a need.
     *
     * The change and its audit row commit together or not at all. The before
     * payload is captured before the fill, so the row carries the real prior
     * state rather than the new one.
     */
    public function updateKebutuhan(UpdateKebutuhanRequest $request, Event $event, KebutuhanEvent $kebutuhan): RedirectResponse
    {
        $this->authorizeNeedBelongsToEvent($event, $kebutuhan);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $event, $kebutuhan): void {
            $before = $this->needPayload($kebutuhan);

            $kebutuhan->fill([
                'nama_kebutuhan' => (string) $request->input('nama_kebutuhan'),
                'jumlah' => (int) $request->input('jumlah'),
                'harga' => (int) $request->input('harga'),
            ])->save();

            AuditLogger::record($actor, 'ubah', 'event', $event->id, $before, $this->needPayload($kebutuhan));
        });

        return $this->backToNeeds($event);
    }

    /**
     * Remove a need.
     *
     * The model soft-deletes, so the row and the audit trail keep their
     * referent. The delete needs no confirmation screen — the specification
     * asks for one on the event, not on a need — so a plain POST is enough.
     */
    public function destroyKebutuhan(Event $event, KebutuhanEvent $kebutuhan): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        $this->authorizeNeedBelongsToEvent($event, $kebutuhan);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $event, $kebutuhan): void {
            $before = $this->needPayload($kebutuhan);

            // Nothing in the specification says what to do with a relation whose
            // need is deleted; leaving it live would point a live link at a
            // dead need and feed a phantom line to the budget (the master
            // plan's ruling).  The cascade is not gated on Vendor write: the
            // need delete is the Admin Event sub-class's action, and a link
            // happening to point at the need must not hand a second module's
            // toggle the power to block it.
            $relations = [];

            foreach ($kebutuhan->eventVendors()->orderBy('id')->get() as $relation) {
                $relations[] = [$relation, $relation->auditPayload()];
            }

            $kebutuhan->delete();

            // The need's own row first, then the relation rows after it, so
            // the log reads cause → consequence.
            AuditLogger::record($actor, 'hapus', 'event', $event->id, $before, null);

            foreach ($relations as [$relation]) {
                $relation->delete();
            }

            foreach ($relations as [$relation, $relationBefore]) {
                AuditLogger::record($actor, 'hapus', 'vendor', $relation->id, $relationBefore, null);
            }
        });

        return $this->backToNeeds($event);
    }

    /**
     * The six editable facts of an event, in the ratified order.
     *
     * The payload is the before/after state of an audit row: the date is a
     * plain `Y-m-d` string (the payload is JSON), the status is its database
     * value and the linked client is the integer id or null.
     *
     * @return array<string, mixed>
     */
    private function eventPayload(Event $event): array
    {
        return [
            'nama_event' => $event->nama_event,
            'tanggal_event' => $event->tanggal_event->toDateString(),
            'lokasi' => $event->lokasi,
            'deskripsi' => $event->deskripsi,
            'status_event' => $event->status_event->value,
            'client_id' => $event->client_id,
        ];
    }

    /**
     * Return to the detail screen, opened on the Kebutuhan tab.
     *
     * The tab is part of the URL, so a mutation lands the visitor back on the
     * section that shows the row they just changed.
     */
    private function backToNeeds(Event $event): RedirectResponse
    {
        return redirect()->route('events.show', ['event' => $event->id, 'tab' => self::DEFAULT_TAB]);
    }

    /**
     * Refuse a need that does not belong to the event the URL names.
     *
     * The routes nest the need under its event, so the pair is the resource:
     * a need of another event does not exist inside this parent, and a silent
     * edit of the wrong row is the failure this closes.
     */
    private function authorizeNeedBelongsToEvent(Event $event, KebutuhanEvent $kebutuhan): void
    {
        if ($kebutuhan->event_id !== $event->id) {
            abort(404);
        }
    }

    /**
     * The four facts of a need, in the ratified order.
     *
     * The payload is the before/after state of an audit row: money and the
     * quantity are integers, and the need is named by its id so the row is
     * unambiguous inside the event it belongs to.
     *
     * @return array<string, mixed>
     */
    private function needPayload(KebutuhanEvent $need): array
    {
        return [
            'id_kebutuhan' => $need->id,
            'nama_kebutuhan' => $need->nama_kebutuhan,
            'jumlah' => $need->jumlah,
            'harga' => $need->harga,
        ];
    }

    /**
     * The eight facts of a budget line, in the ratified order.
     *
     * Identical to the register's payload by contract, not by inheritance: this
     * controller is a fourth writer of the same shape, and Task 2's
     * `test_the_delete_payload_matches_the_creating_screen_s_payload` compares the
     * two arrays so the copies cannot drift.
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
     * The five facts of an expense, in the ratified order.
     *
     * `id_budget` names the parent and `id_pengeluaran` the row itself, which is
     * what tells an expense's `hapus` row apart from its line's.
     *
     * @return array<string, mixed>
     */
    private function pengeluaranPayload(Pengeluaran $pengeluaran): array
    {
        return [
            'id_pengeluaran' => $pengeluaran->id,
            'id_budget' => $pengeluaran->budget_event_id,
            'tanggal_pengeluaran' => $pengeluaran->tanggal_pengeluaran->toDateString(),
            'jumlah' => $pengeluaran->jumlah,
            'keterangan' => $pengeluaran->keterangan,
        ];
    }

    /**
     * A whole-rupiah amount in the specification's own format.
     *
     * `Rp` with dots as the thousands separator — the convention the
     * specification's example uses (`Rp10.000.000`). The one home of the
     * format, so the tab never renders a figure by hand.
     */
    private function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    /**
     * The tab the request names, or the default.
     *
     * An unknown value — including a crafted `?tab[]=…` that arrives as an
     * array — is not a tab: the screen shows the default instead of failing.
     */
    private function resolveTab(mixed $raw): string
    {
        return is_string($raw) && in_array($raw, self::TABS, true) ? $raw : self::DEFAULT_TAB;
    }

    /**
     * The event's status changes, newest first.
     *
     * The source is the event's own `ubah` audit rows: no second table. A row
     * whose status did not move — an ordinary field edit, or a need's own
     * `ubah` row, which carries no status at all — is not a status change and
     * does not belong in the history.
     *
     * @return Collection<int, AuditLog>
     */
    private function statusHistory(Event $event): Collection
    {
        return AuditLog::query()
            ->where('entity', 'event')
            ->where('entity_id', $event->id)
            ->where('action', 'ubah')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->get()
            ->filter(static fn (AuditLog $log): bool => ($log->before_value[self::STATUS_KEY] ?? null)
                !== ($log->after_value[self::STATUS_KEY] ?? null))
            ->values();
    }

    /**
     * The actor names of the history rows, keyed by account id.
     *
     * `AuditLog` has no `actor()` relation, so the names are resolved in one
     * query for the whole history rather than one per row.
     *
     * @param  Collection<int, AuditLog>  $history
     * @return array<int, string>
     */
    private function actorNames(Collection $history): array
    {
        $ids = $history->pluck('actor_id')->filter()->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->pluck('nama', 'id')->all();
    }

    /**
     * The Client accounts the link select offers, ordered by name.
     *
     * Only a Client may be linked to an event, so the select lists that one
     * role; the empty option that clears the link is the view's.
     *
     * @return Collection<int, User>
     */
    private function clients(): Collection
    {
        return User::query()
            ->where('peran', Role::Client)
            ->orderBy('nama')
            ->get();
    }

    /**
     * The Indonesian long month names, keyed by the English month number.
     *
     * `date('m')` returns `01`–`12`, so the map is keyed that way and the view
     * needs no locale extension: it sidesteps the English/Indonesian month
     * trap (`Maret`/`March`, `Mei`/`May`) with no `ext-intl` dependency.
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
