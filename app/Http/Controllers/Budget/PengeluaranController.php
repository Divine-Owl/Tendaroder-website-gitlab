<?php

namespace App\Http\Controllers\Budget;

use App\Audit\AuditLogger;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\StorePengeluaranRequest;
use App\Http\Requests\Budget\UpdatePengeluaranRequest;
use App\Models\BudgetEvent;
use App\Models\Pengeluaran;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pengeluaran — the expenditure of one budget line
 * (concept/pages/budgeting.md:32-41, concept/07-budgeting.md:47-56).
 *
 * Two invariants hold for every action here. The line comes from the route,
 * never from the payload: the expenditure is a resource of exactly one budget
 * line, so a crafted pair is a resource that does not exist and answers 404.
 * And every write is audited on that line, in the same transaction as the
 * change itself: the closed vocabulary has no `pengeluaran` entity, so the
 * row is keyed by the budget line's id and names the expenditure in its
 * payload.
 */
class PengeluaranController extends Controller
{
    /**
     * Show the record-expense form of a budget line.
     *
     * The screen is write-only: a read-only account gets 403 here, not a
     * hidden button. The line is context, not a choice — the route carries it.
     */
    public function create(BudgetEvent $budget): View
    {
        Gate::authorize('write-module', Module::Budgeting);

        return view('budget.pengeluaran.form', [
            'budget' => $budget->loadMissing('event'),
            'pengeluaran' => new Pengeluaran,
            'mode' => 'create',
            'heading' => 'Catat Pengeluaran',
            'headingEnglish' => 'Record expenditure',
            'submitLabel' => 'Simpan',
            'formAction' => route('budgets.pengeluaran.store', $budget),
            // One formatter for the money: the view never formats a figure by
            // hand.
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StorePengeluaranRequest::englishMessages(session(StorePengeluaranRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Record the expenditure the request describes.
     *
     * The request has already authorised the write. The expenditure row and
     * the audit row that records it commit together or not at all: an
     * expenditure that was never audited is exactly what the audit log exists
     * to prevent.
     */
    public function store(StorePengeluaranRequest $request, BudgetEvent $budget): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $budget): void {
            // The line comes from the relation, never from the payload: a
            // crafted payload cannot move the expenditure onto another line.
            $pengeluaran = $budget->expenses()->create([
                'tanggal_pengeluaran' => (string) $request->input('tanggal_pengeluaran'),
                'jumlah' => (int) $request->input('jumlah'),
                'keterangan' => $request->input('keterangan'),
            ]);

            // The closed vocabulary has no `pengeluaran` entity: the row is
            // `buat` on `budget`, keyed by the line's id, with the expenditure
            // named in the payload.
            AuditLogger::record($actor, 'buat', 'budget', $budget->id, null, $this->pengeluaranPayload($pengeluaran));
        });

        return $this->backToAnggaran($budget);
    }

    /**
     * Show the edit form of an expenditure.
     *
     * An expenditure is a resource of exactly one budget line: a crafted URL
     * pairing this line with another line's expenditure is a resource that
     * does not exist, so it is refused with 404 rather than editing the wrong
     * row.
     */
    public function edit(BudgetEvent $budget, Pengeluaran $pengeluaran): View
    {
        Gate::authorize('write-module', Module::Budgeting);

        $this->authorizePengeluaranBelongsToBudget($budget, $pengeluaran);

        return view('budget.pengeluaran.form', [
            'budget' => $budget->loadMissing('event'),
            'pengeluaran' => $pengeluaran,
            'mode' => 'edit',
            'heading' => 'Ubah Pengeluaran',
            'headingEnglish' => 'Edit expenditure',
            'submitLabel' => 'Simpan',
            'formAction' => route('budgets.pengeluaran.update', [$budget, $pengeluaran]),
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'english' => UpdatePengeluaranRequest::englishMessages(session(UpdatePengeluaranRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes to an expenditure.
     *
     * The change and its audit row commit together or not at all. The before
     * payload is captured before the fill, so the row carries the real prior
     * state rather than the new one.
     */
    public function update(UpdatePengeluaranRequest $request, BudgetEvent $budget, Pengeluaran $pengeluaran): RedirectResponse
    {
        $this->authorizePengeluaranBelongsToBudget($budget, $pengeluaran);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $budget, $pengeluaran): void {
            $before = $this->pengeluaranPayload($pengeluaran);

            $pengeluaran->fill([
                'tanggal_pengeluaran' => (string) $request->input('tanggal_pengeluaran'),
                'jumlah' => (int) $request->input('jumlah'),
                'keterangan' => $request->input('keterangan'),
            ])->save();

            AuditLogger::record($actor, 'ubah', 'budget', $budget->id, $before, $this->pengeluaranPayload($pengeluaran));
        });

        return $this->backToAnggaran($budget);
    }

    /**
     * Deactivate an expenditure.
     *
     * The model soft-deletes, so the row and the audit trail keep their
     * referent. The deactivation needs no confirmation screen — the
     * specification asks for one on the event delete only — so a plain POST is
     * enough.
     */
    public function destroy(BudgetEvent $budget, Pengeluaran $pengeluaran): RedirectResponse
    {
        Gate::authorize('write-module', Module::Budgeting);

        $this->authorizePengeluaranBelongsToBudget($budget, $pengeluaran);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $budget, $pengeluaran): void {
            $before = $this->pengeluaranPayload($pengeluaran);

            $pengeluaran->delete();

            AuditLogger::record($actor, 'hapus', 'budget', $budget->id, $before, null);
        });

        return $this->backToAnggaran($budget);
    }

    /**
     * Refuse an expenditure that does not belong to the budget the URL names.
     *
     * The routes nest the expenditure under its line, so the pair is the
     * resource: an expenditure of another line does not exist inside this
     * parent, and editing the wrong row is the failure this closes.
     */
    private function authorizePengeluaranBelongsToBudget(BudgetEvent $budget, Pengeluaran $pengeluaran): void
    {
        if ($pengeluaran->budget_event_id !== $budget->id) {
            abort(404);
        }
    }

    /**
     * Return to the event's Anggaran tab, where the ledger shows the change.
     */
    private function backToAnggaran(BudgetEvent $budget): RedirectResponse
    {
        return redirect()->route('events.show', ['event' => $budget->event_id, 'tab' => 'anggaran']);
    }

    /**
     * The five facts of an expenditure, in the ratified order.
     *
     * The row is keyed by the budget line, so `id_budget` names its parent and
     * `id_pengeluaran` names the row itself: a budget's own row carries
     * `id_budget` and no `id_pengeluaran`, so the two are told apart (the
     * shape EventDeleteTest uses to separate an event row from a need row).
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
}
