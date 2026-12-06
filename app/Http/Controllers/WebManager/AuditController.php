<?php

namespace App\Http\Controllers\WebManager;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\WebManagerNotice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The read-only audit register (concept/pages/web-manager.md:168-174).
 *
 * The list reads the `audit_logs` table and writes nothing: there is **no
 * POST route** under `/admin/audit` at all, so the read-only guarantee lives
 * in the routing layer and not in a hidden button. A test asserts that a
 * POST answers 405.
 *
 * The filters never 422: an unknown actor, entity or action falls back to
 * "all" and an unreadable date is ignored. A register that refuses a filter
 * is a register nobody reads.
 */
class AuditController extends Controller
{
    /**
     * How many rows one page holds.
     */
    private const PER_PAGE = 25;

    /**
     * The audit register.
     *
     * Read is authorised here, on the server, on every request: the platform
     * role and the content module's read are two different questions, and
     * both must answer yes.
     */
    public function index(Request $request): View|JsonResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $filters = $this->filters($request);

        $query = AuditLog::query()
            ->orderByDesc('timestamp')
            ->orderByDesc('id');

        if ($filters['aktor'] !== null) {
            $query->where('actor_id', $filters['aktor']);
        }

        if ($filters['entitas'] !== null) {
            $query->where('entity', $filters['entitas']);
        }

        if ($filters['aksi'] !== null) {
            $query->where('action', $filters['aksi']);
        }

        if ($filters['dari'] !== null) {
            $query->where('timestamp', '>=', $filters['dari'].' 00:00:00');
        }

        if ($filters['sampai'] !== null) {
            $query->where('timestamp', '<=', $filters['sampai'].' 23:59:59');
        }

        $rows = $query->paginate(self::PER_PAGE)->withQueryString();

        // The actor names, resolved in one query for the whole page. A
        // missing actor renders `#id` and the stored role slug: the log
        // outlives the account.
        $actors = User::query()
            ->whereIn('id', $rows->getCollection()->pluck('actor_id')->unique())
            ->get()
            ->keyBy('id');

        $data = [
            'rows' => $rows,
            'actors' => $actors,
            // The actor select lists only the accounts the log names.
            'actorOptions' => $this->actorOptions(),
            'entities' => AuditLog::ENTITIES,
            'actions' => AuditLog::ACTIONS,
            'filters' => $filters,
            'notice' => WebManagerNotice::current(),
        ];

        // A fragment request (the filter form's in-place navigation) asks for
        // the results block alone: the same rows, actors and filters the full
        // screen passes render the partial.
        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('web-manager.audit._results', $data)->render(),
            ]);
        }

        return view('web-manager.audit.index', $data);
    }

    /**
     * The filters the request asks for, each one falling back to "all".
     *
     * @return array{aktor: ?int, entitas: ?string, aksi: ?string, dari: ?string, sampai: ?string, saya: bool}
     */
    private function filters(Request $request): array
    {
        // The rules are the specification's own: an integer that exists, a
        // member of the closed vocabulary, and a date the register can read.
        $validator = Validator::make($request->query(), [
            'aktor' => ['nullable', 'integer', 'exists:users,id'],
            'entitas' => ['nullable', Rule::in(AuditLog::ENTITIES)],
            'aksi' => ['nullable', Rule::in(AuditLog::ACTIONS)],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $errors = $validator->errors();

        $aktor = $errors->has('aktor') ? null : $request->query('aktor');
        $entitas = $errors->has('entitas') ? null : $request->query('entitas');
        $aksi = $errors->has('aksi') ? null : $request->query('aksi');
        $dari = $errors->has('dari') ? null : $request->query('dari');
        $sampai = $errors->has('sampai') ? null : $request->query('sampai');

        // An inverted period is swapped, never refused: both ends are
        // inclusive and a register never 422s on a filter.
        if (is_string($dari) && is_string($sampai) && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        // The shortcut wins over the actor filter: "my actions" is "my
        // actions", whatever the actor select says.
        $saya = $request->query('saya') === '1';

        if ($saya) {
            $aktor = (int) $request->user()->id;
        }

        return [
            'aktor' => is_numeric($aktor) ? (int) $aktor : null,
            'entitas' => is_string($entitas) ? $entitas : null,
            'aksi' => is_string($aksi) ? $aksi : null,
            'dari' => is_string($dari) ? $dari : null,
            'sampai' => is_string($sampai) ? $sampai : null,
            'saya' => $saya,
        ];
    }

    /**
     * The accounts the log names — the only ones the actor select offers.
     *
     * @return Collection<int, User>
     */
    private function actorOptions(): Collection
    {
        return User::query()
            ->whereIn('id', AuditLog::query()->distinct()->pluck('actor_id'))
            ->orderBy('nama')
            ->get();
    }
}
