<?php

namespace App\Http\Controllers\Owner;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreWebManagerRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SessionTerminator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Owner — the single Web Manager slot (concept/03-account-system.md).
 *
 * The Owner creates and revokes the Web Manager account, and sees its
 * status. At most one Web Manager account is active at a time: creating a
 * new one revokes the account in the slot. The gate decides who may act:
 * the policy refuses any target that is not the Web Manager account, so the
 * Owner's own account, a Staff account, a Client and a Manager account sit
 * outside the Owner's reach on these routes.
 *
 * The Owner never sees the second factor: the secret is generated on the
 * Web Manager's own first sign-in, on its enrolment page.
 */
class WebManagerController extends Controller
{
    /**
     * The name of the advisory lock that guards the slot.
     *
     * The lock is connection-scoped and needs no schema change, so it works
     * no matter how many Owner rows exist.
     */
    public const LOCK_NAME = 'tendaroder.web_manager.slot';

    /**
     * How long a request waits for the slot lock, in seconds.
     */
    private const LOCK_TIMEOUT = 10;

    /**
     * The bilingual notice shown when the slot lock could not be taken.
     *
     * @var array{id: string, en: string}
     */
    public const LOCK_NOTICE = [
        'id' => 'Akun Web Manager sedang dibuat oleh permintaan lain. Coba lagi sebentar lagi.',
        'en' => 'The Web Manager account is being created by another request. Please try again in a moment.',
    ];

    /**
     * The bilingual notice shown after rotating the Web Manager's authenticator device.
     *
     * @var array{id: string, en: string}
     */
    public const TWO_FACTOR_RESET_NOTICE = [
        'id' => 'Perangkat autentikator Web Manager telah direset. Akun wajib memindai kode QR baru saat masuk berikutnya.',
        'en' => 'Web Manager authenticator device reset. The account must enrol a new QR code on next sign-in.',
    ];

    /**
     * The Web Manager accounts and their status.
     *
     * The last sign-in is derived from the audit log: the data model carries
     * no last-login column, and the `masuk` entries are the record of every
     * completed sign-in.
     */
    public function index(): View
    {
        Gate::authorize('manage-web-manager');

        $webManagers = User::query()
            ->where('peran', Role::WebManager)
            ->orderBy('id')
            ->get();

        $lastSignIns = AuditLog::query()
            ->where('action', 'masuk')
            ->where('entity', 'akun')
            ->whereIn('entity_id', $webManagers->pluck('id'))
            // The audit log grows forever, so the last sign-in is
            // aggregated by the database instead of being read row by row
            // into PHP. The model's `timestamp` cast keeps the aggregated
            // value a date instance for the view.
            ->selectRaw('entity_id, MAX(`timestamp`) as `timestamp`')
            ->groupBy('entity_id')
            ->get()
            ->mapWithKeys(fn ($log) => [$log->entity_id => $log->timestamp]);

        return view('owner.web-manager.index', [
            'webManagers' => $webManagers,
            'lastSignIns' => $lastSignIns,
        ]);
    }

    /**
     * Show the web-manager-creation form.
     *
     * The English companion of a failed field is resolved from the stable
     * rule keys the request remembered, so the copy survives a reworded
     * Indonesian message.
     */
    public function create(): View
    {
        Gate::authorize('manage-web-manager');

        return view('owner.web-manager.create', [
            'english' => StoreWebManagerRequest::englishMessages(session(StoreWebManagerRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the Web Manager account the request describes.
     *
     * The slot holds one active account: creating a new one revokes the
     * account already in it. The whole operation runs inside one database
     * transaction, guarded by the slot's advisory lock — a row lock alone
     * cannot help when the slot is still empty, because there is no row to
     * lock.
     */
    public function store(StoreWebManagerRequest $request): RedirectResponse
    {
        Gate::authorize('manage-web-manager');

        $actor = Auth::user();
        $revoked = null;
        $acquired = false;

        try {
            // The advisory lock is taken on the connection the transaction
            // below uses, and released in the `finally` — even when the
            // transaction throws.
            $lock = DB::selectOne('SELECT GET_LOCK(?, ?) AS acquired', [self::LOCK_NAME, self::LOCK_TIMEOUT]);
            $acquired = (int) ($lock->acquired ?? 0) === 1;

            if (! $acquired) {
                // The lock is held elsewhere, or the wait timed out. The
                // request fails cleanly: no account is created, no account
                // is revoked and nothing is audited.
                return redirect()->route('owner.web-manager.index')
                    ->with('web_manager_notice', self::LOCK_NOTICE);
            }

            DB::transaction(function () use ($request, $actor, &$revoked): void {
                // The account in the slot, locked for the rest of the
                // transaction: it may not change underneath this one.
                $active = User::query()
                    ->where('peran', Role::WebManager)
                    ->where('status', AccountStatus::Aktif)
                    ->lockForUpdate()
                    ->first();

                if ($active !== null) {
                    $before = ['status' => $active->accountStatus()->value];

                    // The old account is revoked, never deleted: its data and
                    // its audit rows stay.
                    $active->status = AccountStatus::Nonaktif;
                    $active->save();

                    AuditLogger::record($actor, 'revoke', 'akun', $active->id, $before, [
                        'status' => AccountStatus::Nonaktif->value,
                    ]);

                    $revoked = $active;
                }

                $webManager = User::create([
                    'nama' => (string) $request->input('nama'),
                    'email' => (string) $request->input('email'),
                    'telepon' => (string) $request->input('telepon'),
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => (string) $request->input('password_awal'),
                    // The role is forced server-side: the request never accepts
                    // `peran`, so a crafted payload cannot mint an account
                    // above the Owner's own level.
                    'peran' => Role::WebManager,
                    'status' => AccountStatus::Aktif,
                    // A Web Manager holds the operational modules through its
                    // role, read-only, so it carries no staff sub-class and no
                    // toggles.
                    'sub_kelas_staff' => null,
                    'izin_modul' => null,
                ]);

                // The new Web Manager account is the actor of its own
                // creation audit. The payload holds the non-secret account
                // facts only: neither the password nor the two-factor secret
                // ever reaches the audit log.
                AuditLogger::record($webManager, 'buat', 'akun', $webManager->id, null, [
                    'nama' => $webManager->nama,
                    'peran' => Role::WebManager->value,
                    'status' => AccountStatus::Aktif->value,
                ]);
            });
        } catch (QueryException $exception) {
            // Two simultaneous creations of the same account both pass the
            // unique rule; only the database index can stop the second one.
            // Its violation is an ordinary inline validation error, never a
            // 500. Every other database failure is rethrown unchanged.
            $request->failOnDuplicate($exception);
        } finally {
            if ($acquired) {
                DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [self::LOCK_NAME]);
            }
        }

        // The revoked account loses access immediately: every session it
        // holds, on every device, ends here.
        if ($revoked !== null) {
            SessionTerminator::terminateAllSessions($revoked);
        }

        return redirect()->route('owner.web-manager.index');
    }

    /**
     * Revoke the Web Manager account.
     *
     * The account is never deleted and its data stays: the status becomes
     * `nonaktif` and the live sessions end. The audit log is append-only,
     * so the revocation adds a row and removes none.
     */
    public function revoke(User $user): RedirectResponse
    {
        Gate::authorize('manage-web-manager', $user);

        // The account is already revoked: there is no change to record and
        // no session to end. The request is answered with a silent redirect.
        if ($user->accountStatus() === AccountStatus::Nonaktif) {
            return redirect()->route('owner.web-manager.index');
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

        return redirect()->route('owner.web-manager.index');
    }

    /**
     * Reset the Web Manager's enrolled authenticator device so a replacement
     * device or developer must complete fresh 2FA enrolment on next sign-in.
     *
     * Two-factor enforcement remains active; active sessions are terminated
     * immediately and the reset is recorded in the append-only audit log.
     */
    public function resetTwoFactor(User $user): RedirectResponse
    {
        Gate::authorize('manage-web-manager', $user);

        if ($user->accountStatus() !== AccountStatus::Aktif) {
            return redirect()->route('owner.web-manager.index');
        }

        $actor = Auth::user();
        $wasConfirmed = $user->hasConfirmedTwoFactor();

        DB::transaction(function () use ($actor, $user, $wasConfirmed): void {
            $user->two_factor_secret = null;
            $user->two_factor_confirmed_at = null;
            $user->save();

            AuditLogger::record($actor, 'ubah', 'akun', $user->id, [
                'two_factor_confirmed' => $wasConfirmed,
            ], [
                'two_factor_confirmed' => false,
            ]);
        });

        SessionTerminator::terminateAllSessions($user);

        return redirect()->route('owner.web-manager.index')
            ->with('web_manager_notice', self::TWO_FACTOR_RESET_NOTICE);
    }
}
