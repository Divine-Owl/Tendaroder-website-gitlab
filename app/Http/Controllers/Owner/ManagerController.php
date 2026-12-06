<?php

namespace App\Http\Controllers\Owner;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreManagerRequest;
use App\Models\User;
use App\Services\SessionTerminator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Owner — Manager-account administration (concept/03-account-system.md).
 *
 * The Owner creates, revokes and reactivates Manager accounts. The gate
 * decides who may act: the policy refuses any target that is not a Manager
 * account, so the Owner's own account, a Staff account, a Client and the
 * Web Manager sit outside the Owner's reach on these routes.
 *
 * This screen is account administration only. The Owner is read-only over
 * operational data, so the list shows Manager accounts and nothing else.
 */
class ManagerController extends Controller
{
    /**
     * The manager list.
     */
    public function index(): View
    {
        Gate::authorize('manage-managers');

        $managers = User::query()
            ->where('peran', Role::Manager)
            ->orderBy('id')
            ->get();

        return view('owner.managers.index', [
            'managers' => $managers,
        ]);
    }

    /**
     * Show the manager-creation form.
     *
     * The English companion of a failed field is resolved from the stable
     * rule keys the request remembered, so the copy survives a reworded
     * Indonesian message.
     */
    public function create(): View
    {
        Gate::authorize('manage-managers');

        return view('owner.managers.create', [
            'english' => StoreManagerRequest::englishMessages(session(StoreManagerRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the Manager account the request describes.
     */
    public function store(StoreManagerRequest $request): RedirectResponse
    {
        Gate::authorize('manage-managers');

        try {
            // The account row and the audit row that records its creation
            // commit together or not at all. A live account whose creation
            // was never audited is exactly what the audit log exists to
            // prevent.
            DB::transaction(function () use ($request): void {
                $manager = User::create([
                    'nama' => (string) $request->input('nama'),
                    'email' => (string) $request->input('email'),
                    'telepon' => (string) $request->input('telepon'),
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => (string) $request->input('password_awal'),
                    // The role is forced server-side: the request never accepts
                    // `peran`, so a crafted payload cannot mint an account
                    // above the Owner's own level.
                    'peran' => Role::Manager,
                    'status' => AccountStatus::Aktif,
                    // A Manager holds every operational module through its
                    // role, so it carries no staff sub-class and no toggles.
                    'sub_kelas_staff' => null,
                    'izin_modul' => null,
                ]);

                // The new Manager account is the actor of its own creation
                // audit. The payload holds the non-secret account facts
                // only: the password never reaches the audit log, neither in
                // plaintext nor hashed.
                AuditLogger::record($manager, 'buat', 'akun', $manager->id, null, [
                    'nama' => $manager->nama,
                    'peran' => Role::Manager->value,
                    'status' => AccountStatus::Aktif->value,
                ]);
            });
        } catch (QueryException $exception) {
            // Two simultaneous creations of the same account both pass the
            // unique rule; only the database index can stop the second one.
            // Its violation is an ordinary inline validation error, never a
            // 500. Every other database failure is rethrown unchanged.
            $request->failOnDuplicate($exception);
        }

        return redirect()->route('owner.managers.index');
    }

    /**
     * Revoke a Manager account.
     *
     * The account is never deleted and its data stays: the status becomes
     * `nonaktif` and the live sessions end.
     */
    public function revoke(User $user): RedirectResponse
    {
        Gate::authorize('manage-managers', $user);

        // The account is already revoked: there is no change to record and
        // no session to end. The request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('owner.managers.index');
        }

        $actor = Auth::user();
        $before = ['status' => $user->accountStatus()->value];

        // The status change and the audit row that records it commit
        // together, exactly as the creation does.
        DB::transaction(function () use ($actor, $user, $before): void {
            $user->status = AccountStatus::Nonaktif;
            $user->save();

            AuditLogger::record($actor, 'revoke', 'akun', $user->id, $before, [
                'status' => AccountStatus::Nonaktif->value,
            ]);
        });

        // The revoked account loses access immediately: every session it
        // holds, on every device, ends here.
        SessionTerminator::terminateAllSessions($user);

        return redirect()->route('owner.managers.index');
    }

    /**
     * Reactivate a revoked Manager account.
     */
    public function reactivate(User $user): RedirectResponse
    {
        Gate::authorize('manage-managers', $user);

        // The account is already active: there is no change to record. The
        // request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Aktif) {
            return redirect()->route('owner.managers.index');
        }

        $actor = Auth::user();
        $before = ['status' => $user->accountStatus()->value];

        DB::transaction(function () use ($actor, $user, $before): void {
            $user->status = AccountStatus::Aktif;
            $user->save();

            // The audit vocabulary has no separate "reactivate" action:
            // `ubah` is the correct mapping.
            AuditLogger::record($actor, 'ubah', 'akun', $user->id, $before, [
                'status' => AccountStatus::Aktif->value,
            ]);
        });

        return redirect()->route('owner.managers.index');
    }
}
