<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\ResetAccountPasswordRequest;
use App\Http\Requests\WebManager\StoreAccountRequest;
use App\Http\Requests\WebManager\UpdateStaffPermissionsRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SessionTerminator;
use App\Support\WebManagerNotice;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Web Manager — the account screens (concept/pages/web-manager.md:119-129).
 *
 * The technical role administers the platform's accounts: it lists every
 * Client, Staff and Manager account, creates the three kinds, revokes,
 * reactivates, resets a password and changes a Staff account's module
 * toggles. The gate decides who may act: the policy refuses any target that
 * is not one of those three kinds, so the Owner's account and another Web
 * Manager account sit outside the Web Manager's reach on these routes.
 */
class UserController extends Controller
{
    /**
     * The account list.
     *
     * The last sign-in is derived from the audit log: the data model carries
     * no last-login column, and the `masuk` entries are the record of every
     * completed sign-in.
     */
    public function index(): View
    {
        Gate::authorize('manageAccounts', User::class);

        $accounts = User::query()
            ->whereIn('peran', [Role::Client, Role::Staff, Role::Manager])
            ->orderBy('id')
            ->get();

        // The audit log grows forever, so the last sign-in is aggregated by
        // the database instead of being read row by row into PHP. The
        // model's `timestamp` cast keeps the aggregated value a date
        // instance for the view.
        $lastSignIns = AuditLog::query()
            ->where('action', 'masuk')
            ->where('entity', 'akun')
            ->whereIn('entity_id', $accounts->pluck('id'))
            ->selectRaw('entity_id, MAX(`timestamp`) as `timestamp`')
            ->groupBy('entity_id')
            ->get()
            ->mapWithKeys(fn ($log) => [$log->entity_id => $log->timestamp]);

        return view('web-manager.users.index', [
            'accounts' => $accounts,
            'lastSignIns' => $lastSignIns,
            'roleLabels' => $this->roleLabels(),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Show the account-creation form.
     *
     * The English companion of a failed field is resolved from the stable
     * rule keys the request remembered, so the copy survives a reworded
     * Indonesian message.
     */
    public function create(): View
    {
        Gate::authorize('manageAccounts', User::class);

        return view('web-manager.users.create', [
            'roleLabels' => $this->roleLabels(),
            'subclassLabels' => $this->subclassLabels(),
            'moduleLabels' => $this->moduleLabels(),
            'english' => StoreAccountRequest::englishMessages(session(StoreAccountRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the account the request describes.
     *
     * The role is mapped from the allow-list the request validated, never
     * from the raw payload: a crafted `peran` cannot mint an Owner or a
     * Web Manager account.
     */
    public function store(StoreAccountRequest $request): RedirectResponse
    {
        Gate::authorize('manageAccounts', User::class);

        $actor = Auth::user();

        try {
            // The account row and the audit row that records its creation
            // commit together or not at all. A live account whose creation
            // was never audited is exactly what the audit log exists to
            // prevent.
            DB::transaction(function () use ($request, $actor): void {
                $role = $this->roleFrom($request->input('peran'));

                // The toggles and the sub-class belong to a Staff account
                // only; the other two kinds carry neither.
                $isStaff = $role === Role::Staff;

                $account = User::create([
                    'nama' => (string) $request->input('nama'),
                    'email' => (string) $request->input('email'),
                    'telepon' => (string) $request->input('telepon'),
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => (string) $request->input('password_awal'),
                    'peran' => $role,
                    'status' => AccountStatus::Aktif,
                    'sub_kelas_staff' => $isStaff
                        ? $request->enum('sub_kelas_staff', StaffSubclass::class)
                        : null,
                    'izin_modul' => $isStaff ? $request->modulePermissions() : null,
                ]);

                // The first password is temporary: the account must replace
                // it at its first sign-in (ruling R18). The flag is not
                // fillable — a payload may never set it — so the controller
                // writes it explicitly.
                $account->harus_ganti_password = true;
                $account->save();

                // The actor is the Web Manager that made the account: every
                // Web Manager action is logged with that role. The payload
                // holds the non-secret account facts only: the password
                // never reaches the audit log, neither in plaintext nor
                // hashed.
                AuditLogger::record($actor, 'buat', 'akun', $account->id, null, [
                    'nama' => $account->nama,
                    'peran' => $account->role()->value,
                    'status' => $account->accountStatus()->value,
                    'sub_kelas_staff' => $account->staffSubclass()?->value,
                    'izin_modul' => $account->izin_modul,
                ]);
            });
        } catch (QueryException $exception) {
            // Two simultaneous creations of the same account both pass the
            // unique rule; only the database index can stop the second one.
            // Its violation is an ordinary inline validation error, never a
            // 500. Every other database failure is rethrown unchanged.
            $request->failOnDuplicate($exception);
        }

        WebManagerNotice::flash(WebManagerNotice::AKUN_DIBUAT);

        return redirect()->route('admin.users.index');
    }

    /**
     * Show the form that changes a Staff account's sub-class and module
     * permissions.
     */
    public function editPermissions(User $user): View
    {
        Gate::authorize('manageAccounts', $user);

        // The screen edits a Staff account's toggles only: a Client and a
        // Manager hold none, so a crafted URL gets a 403 rather than a form.
        abort_unless($user->role() === Role::Staff, 403);

        return view('web-manager.users.permissions', [
            'account' => $user,
            'subclass' => $user->staffSubclass()?->value,
            'permissions' => $user->izin_modul ?? [],
            'subclassLabels' => $this->subclassLabels(),
            'moduleLabels' => $this->moduleLabels(),
            'english' => UpdateStaffPermissionsRequest::englishMessages(
                session(UpdateStaffPermissionsRequest::FAILURE_KEYS, []),
            ),
        ]);
    }

    /**
     * Apply the sub-class and module permissions the request describes.
     *
     * The screen edits two facts only: the account's name, email, phone,
     * password and role are not part of the payload, so a crafted one
     * changes nothing there.
     */
    public function updatePermissions(UpdateStaffPermissionsRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('manageAccounts', $user);

        abort_unless($user->role() === Role::Staff, 403);

        $actor = Auth::user();

        // The permission change and the audit row that records it commit
        // together or not at all — exactly as the creation does. A change
        // that was never audited is what the audit log exists to prevent.
        DB::transaction(function () use ($request, $actor, $user): void {
            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            $before = [
                'sub_kelas_staff' => $user->staffSubclass()?->value,
                'izin_modul' => $user->izin_modul,
            ];

            $user->sub_kelas_staff = $request->enum('sub_kelas_staff', StaffSubclass::class);
            $user->izin_modul = $request->modulePermissions();
            $user->save();

            // The actor is the signed-in Web Manager.
            AuditLogger::record($actor, 'ubah', 'akun', $user->id, $before, [
                'sub_kelas_staff' => $user->staffSubclass()?->value,
                'izin_modul' => $user->izin_modul,
            ]);
        });

        return redirect()->route('admin.users.index');
    }

    /**
     * Show the form that resets an account's initial password.
     */
    public function showReset(User $user): View
    {
        Gate::authorize('manageAccounts', $user);

        return view('web-manager.users.password', [
            'account' => $user,
            'english' => ResetAccountPasswordRequest::englishMessages(
                session(ResetAccountPasswordRequest::FAILURE_KEYS, []),
            ),
        ]);
    }

    /**
     * Reset the account's initial password.
     *
     * The reset sets the hash and the temporary-password flag, and ends the
     * account's live sessions: a reset is what an operator does when a
     * credential may be compromised.
     */
    public function resetPassword(ResetAccountPasswordRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('manageAccounts', $user);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $user): void {
            // The model casts `password` to `hashed`, so the plaintext is
            // hashed on its way into the database.
            $user->password = (string) $request->input('password_awal');

            // The reset password is temporary too: the account must replace
            // it at its next sign-in.
            $user->harus_ganti_password = true;
            $user->save();

            // The row says the password was reset; it never carries the
            // password itself, neither in plaintext nor hashed.
            AuditLogger::record($actor, 'ubah', 'akun', $user->id, null, [
                'password_awal_disetel' => true,
                'harus_ganti_password' => true,
            ]);
        });

        // The sessions end after the commit, never inside it: a session that
        // ends before the row is written would leave a reset that never
        // happened.
        SessionTerminator::terminateAllSessions($user);

        WebManagerNotice::flash(WebManagerNotice::AKUN_KATA_SANDI_DISETEL);

        return redirect()->route('admin.users.index');
    }

    /**
     * Revoke an account.
     *
     * The account is never deleted and its data stays: the status becomes
     * `nonaktif` and the live sessions end.
     */
    public function revoke(User $user): RedirectResponse
    {
        Gate::authorize('manageAccounts', $user);

        // The account is already revoked: there is no change to record and
        // no session to end. The request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('admin.users.index');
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

        WebManagerNotice::flash(WebManagerNotice::AKUN_DICABUT);

        return redirect()->route('admin.users.index');
    }

    /**
     * Reactivate a revoked account.
     */
    public function reactivate(User $user): RedirectResponse
    {
        Gate::authorize('manageAccounts', $user);

        // The account is already active: there is no change to record. The
        // request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Aktif) {
            return redirect()->route('admin.users.index');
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

        WebManagerNotice::flash(WebManagerNotice::AKUN_DIAKTIFKAN);

        return redirect()->route('admin.users.index');
    }

    /**
     * The role the payload names, mapped from the allow-list.
     *
     * The request validated the value against the three kinds the Web
     * Manager may mint, so the mapping is total: a payload naming the Owner
     * or the Web Manager never reaches this method.
     */
    private function roleFrom(mixed $peran): Role
    {
        return match ($peran) {
            Role::Client->value => Role::Client,
            Role::Staff->value => Role::Staff,
            Role::Manager->value => Role::Manager,
            // The allow-list is the authority: nothing else is mapped.
            default => Role::Client,
        };
    }

    /**
     * The labels the account screen shows for the three kinds it may mint.
     *
     * @return array<string, string>
     */
    private function roleLabels(): array
    {
        return [
            Role::Client->value => 'Client',
            Role::Staff->value => 'Staff',
            Role::Manager->value => 'Manager',
        ];
    }

    /**
     * The labels the account screen shows for the four sub-classes.
     *
     * @return array<string, string>
     */
    private function subclassLabels(): array
    {
        return [
            StaffSubclass::AdminEvent->value => 'Admin Event',
            StaffSubclass::Keuangan->value => 'Keuangan',
            StaffSubclass::Marketing->value => 'Marketing',
        ];
    }

    /**
     * The labels the account screen shows for the four operational modules.
     *
     * @return array<string, string>
     */
    private function moduleLabels(): array
    {
        return [
            Module::Event->value => 'Event',
            Module::Vendor->value => 'Vendor',
            Module::Budgeting->value => 'Anggaran',
            Module::Content->value => 'Konten',
        ];
    }
}
