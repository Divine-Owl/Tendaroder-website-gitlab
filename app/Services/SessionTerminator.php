<?php

namespace App\Services;

use App\Audit\AuditLogger;
use App\Models\User;
use App\Support\SessionNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * How a session ends in this application.
 *
 * Two ways, both owned here: every session of an account ends at once when
 * the account is revoked, and the current session ends when the session
 * security decides it must — a revoked account that replays an old cookie,
 * or a Web Manager that stayed idle for 30 minutes.
 */
class SessionTerminator
{
    /**
     * End every live session belonging to the user, on every device.
     *
     * With the database session driver this deletes the user's rows from
     * the sessions table. The account-revocation paths (staff, manager, web
     * manager) call it so a revoked account loses access immediately; a
     * plain logout, by contrast, only ever ends the current session.
     *
     * The connection and the table are the configured ones: a deployment
     * that moves the sessions table elsewhere must still lose the sessions
     * it revokes. A `null` session connection resolves to the default one.
     */
    public static function terminateAllSessions(User $user): void
    {
        DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }

    /**
     * End the current session of an account.
     *
     * Two callers, one sequence. A forced logout passes the rule of the
     * notice the visitor reads on the sign-in page (`account_inactive`,
     * `idle_timeout`); a voluntary logout — the visitor pressing "Keluar" —
     * passes nothing, and its audit row stays exactly the row it has always
     * been: no payload at all.
     *
     * The order is fail-safe, and it is the one place that decides it: the
     * session ends first, the audit row is written afterwards. A failing
     * audit write may turn the request into a 500, but the account is
     * already signed out — which is the outcome that protects the system.
     * The reverse order would leave a revoked account signed in whenever
     * the write failed.
     */
    public static function endCurrentSession(Request $request, User $user, ?string $rule = null): RedirectResponse
    {
        // The actor is captured first: after the logout there is no user
        // left to name the audit row after.
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($rule === null) {
            // A voluntary logout says nothing about why: the row carries no
            // before/after payload.
            AuditLogger::record($user, 'keluar', 'akun', $user->getKey());
        } else {
            // The notice explains the forced logout on the sign-in page. It
            // is flashed after the invalidation, which empties the session.
            SessionNotice::flash($rule);

            // The reason tells the two forced logouts apart in the log.
            AuditLogger::record($user, 'keluar', 'akun', $user->getKey(), null, [
                'reason' => $rule,
            ]);
        }

        return redirect()->route('login');
    }
}
