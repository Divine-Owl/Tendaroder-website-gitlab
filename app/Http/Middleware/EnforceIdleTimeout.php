<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Services\SessionTerminator;
use App\Support\SessionNotice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The idle timeout of the Web Manager session.
 *
 * The spec gives the Web Manager one idle limit: the session ends after 30
 * minutes without activity. No other role has one, so the rule is checked
 * for the Web Manager only.
 *
 * The last activity is kept in the session payload as an integer Unix
 * timestamp. The `sessions` table carries the same moment in its
 * `last_activity` column, but reading that column back for the current
 * session costs a query on every request, for no benefit: the payload is
 * written by the same driver on the same cadence.
 */
class EnforceIdleTimeout
{
    /**
     * How long the Web Manager may stay idle: 30 minutes, in seconds.
     */
    public const TIMEOUT_SECONDS = 30 * 60;

    /**
     * The session key holding the last activity's Unix timestamp.
     */
    public const LAST_ACTIVITY_KEY = 'last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->role() !== Role::WebManager) {
            return $next($request);
        }

        $now = now()->timestamp;

        // The timestamp is the one the last request left behind: this
        // middleware runs before the request is handled.
        $lastActivity = $request->session()->get(self::LAST_ACTIVITY_KEY);

        if (is_numeric($lastActivity) && $now - (int) $lastActivity >= self::TIMEOUT_SECONDS) {
            // How a session ends has one owner, `SessionTerminator`; this
            // middleware only decides *when* it ends.
            return SessionTerminator::endCurrentSession($request, $user, SessionNotice::IDLE_TIMEOUT);
        }

        // The request is the activity, so the timestamp moves forward on
        // every request. A session that keeps making requests never times
        // out.
        $request->session()->put(self::LAST_ACTIVITY_KEY, $now);

        return $next($request);
    }
}
