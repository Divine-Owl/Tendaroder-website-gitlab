<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Services\SessionTerminator;
use App\Support\SessionNotice;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The backstop for a revoked account that replays an old session cookie.
 *
 * The account's status is re-read on every authenticated request, so a
 * revocation takes effect on the account's very next request even when the
 * session row survived the revocation. Every role is covered: a revoked
 * account may not keep working, whoever it belongs to.
 *
 * A guest is left alone — browsing the public site is not an error — and
 * so is the Web Manager's pending two-factor state, which is not an
 * authenticated session at all.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $next($request);
        }

        // The status is read again from the database: the account in the
        // session may be the one the Owner revoked a minute ago. An account
        // without a row is not a revoked account — the guard reads the
        // account from the database on every request, so a session whose
        // account is gone never reaches this point as an authenticated one.
        $account = User::query()->find($user->getKey());

        if ($account === null || $account->accountStatus() === AccountStatus::Aktif) {
            return $next($request);
        }

        // How a session ends has one owner, `SessionTerminator`; this
        // middleware only decides *when* it ends.
        return SessionTerminator::endCurrentSession($request, $user, SessionNotice::ACCOUNT_INACTIVE);
    }
}
