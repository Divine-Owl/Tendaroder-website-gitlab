<?php

namespace App\Http\Controllers\Manager;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\StoreStaffRequest;
use App\Http\Requests\Manager\UpdateStaffPermissionsRequest;
use App\Models\User;
use App\Services\SessionTerminator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manager — staff account administration (concept/pages/staff-management.md).
 *
 * The Manager creates, revokes and reactivates Staff accounts. The gate
 * decides who may act: the policy refuses any target that is not a Staff
 * account, so the Owner, another Manager, a Client and the Web Manager sit
 * outside the Manager's reach.
 */
class StaffController extends Controller
{
    /**
     * The staff list.
     */
    public function index(): View
    {
        Gate::authorize('manage-staff');

        $staff = User::query()
            ->where('peran', Role::Staff)
            ->orderBy('id')
            ->get();

        return view('manager.staff.index', [
            'staff' => $staff,
            'subclassLabels' => $this->subclassLabels(),
            'moduleLabels' => $this->moduleLabels(),
            'moduleNotes' => $this->moduleNotes(),
        ]);
    }

    /**
     * Show the staff-creation form.
     *
     * The English companion of a failed field is resolved from the stable
     * rule keys the request remembered, so the copy survives a reworded
     * Indonesian message.
     */
    public function create(): View
    {
        Gate::authorize('manage-staff');

        return view('manager.staff.create', [
            'subclassLabels' => $this->subclassLabels(),
            'moduleLabels' => $this->moduleLabels(),
            'moduleNotes' => $this->moduleNotes(),
            'english' => StoreStaffRequest::englishMessages(session(StoreStaffRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the Staff account the request describes.
     */
    public function store(StoreStaffRequest $request): RedirectResponse
    {
        Gate::authorize('manage-staff');

        try {
            // The account row and the audit row that records its creation
            // commit together or not at all. A live account whose creation
            // was never audited is exactly what the audit log exists to
            // prevent.
            DB::transaction(function () use ($request): void {
                $staff = User::create([
                    'nama' => (string) $request->input('nama'),
                    'email' => (string) $request->input('email'),
                    'telepon' => (string) $request->input('telepon'),
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => (string) $request->input('password_awal'),
                    // The role is forced server-side: the request never accepts
                    // `peran`, so a crafted payload cannot mint an account
                    // above the Manager's own level.
                    'peran' => Role::Staff,
                    'status' => AccountStatus::Aktif,
                    'sub_kelas_staff' => $request->enum('sub_kelas_staff', StaffSubclass::class),
                    'izin_modul' => $request->modulePermissions(),
                ]);

                // The Manager sets the initial password; the staff account
                // must replace it at its first sign-in (user decision
                // 2026-11-05). The flag is not fillable: it is set after the
                // row, like the Web Manager's account controller does.
                $staff->harus_ganti_password = true;
                $staff->save();

                // The new Staff account is the actor of its own creation audit.
                // The payload holds the non-secret account facts only: the
                // password never reaches the audit log, neither in plaintext nor
                // hashed.
                AuditLogger::record($staff, 'buat', 'akun', $staff->id, null, [
                    'nama' => $staff->nama,
                    'peran' => Role::Staff->value,
                    'sub_kelas_staff' => $staff->staffSubclass()?->value,
                    'izin_modul' => $staff->izin_modul,
                    'status' => AccountStatus::Aktif->value,
                    'harus_ganti_password' => true,
                ]);
            });
        } catch (QueryException $exception) {
            // Two simultaneous creations of the same account both pass the
            // unique rule; only the database index can stop the second one.
            // Its violation is an ordinary inline validation error, never a
            // 500. Every other database failure is rethrown unchanged.
            $request->failOnDuplicate($exception);
        }

        return redirect()->route('manager.staff.index');
    }

    /**
     * Revoke a Staff account.
     *
     * The account is never deleted and its data stays: the status becomes
     * `nonaktif` and the live sessions end.
     */
    public function revoke(User $user): RedirectResponse
    {
        Gate::authorize('manage-staff', $user);

        // The account is already revoked: there is no change to record and
        // no session to end. The request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('manager.staff.index');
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

        return redirect()->route('manager.staff.index');
    }

    /**
     * Reactivate a revoked Staff account.
     */
    public function reactivate(User $user): RedirectResponse
    {
        Gate::authorize('manage-staff', $user);

        // The account is already active: there is no change to record. The
        // request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Aktif) {
            return redirect()->route('manager.staff.index');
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

        return redirect()->route('manager.staff.index');
    }

    /**
     * Show the form that changes a Staff account's sub-class and module
     * permissions.
     *
     * A revoked account's permissions may not be edited — the specification
     * forbids it until the account is reactivated — so the screen answers
     * with the same silent redirect the revoke/reactivate actions use.
     */
    public function editPermissions(User $user): View|RedirectResponse
    {
        // The policy refuses a target that is not a Staff account, so the
        // Owner, another Manager, a Client and the Web Manager sit outside
        // the Manager's reach.
        Gate::authorize('manage-staff', $user);

        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('manager.staff.index');
        }

        return view('manager.staff.permissions', [
            'staff' => $user,
            'subclass' => $user->staffSubclass()?->value,
            'permissions' => $user->izin_modul ?? [],
            'subclassLabels' => $this->subclassLabels(),
            'moduleLabels' => $this->moduleLabels(),
            'moduleNotes' => $this->moduleNotes(),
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
        Gate::authorize('manage-staff', $user);

        // A revoked account's permissions may not be edited: there is no
        // change to record, so the request is answered with a silent
        // redirect and no audit row.
        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('manager.staff.index');
        }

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

            // The actor is the signed-in Manager — unlike a creation row,
            // where the new account is the actor of its own creation.
            AuditLogger::record($actor, 'ubah', 'akun', $user->id, $before, [
                'sub_kelas_staff' => $user->staffSubclass()?->value,
                'izin_modul' => $user->izin_modul,
            ]);
        });

        return redirect()->route('manager.staff.index');
    }

    /**
     * The labels the staff screen shows for the four sub-classes.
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
     * The labels the staff screen shows for the four operational modules.
     *
     * @return array<string, string>
     */
    private function moduleLabels(): array
    {
        return [
            Module::Event->value => 'Event',
            Module::Vendor->value => 'Vendor',
            Module::Budgeting->value => 'Anggaran',
            'laporan' => 'Laporan',
            Module::Content->value => 'Konten',
        ];
    }

    /**
     * The toggle of the reports surface, with the note the row carries:
     * the toggle may read, it may never write.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function moduleNotes(): array
    {
        return [
            'laporan' => [
                'id' => 'Laporan — baca saja, selalu nonaktif secara bawaan',
                'en' => 'Reports — read only, always off by default',
            ],
        ];
    }
}
