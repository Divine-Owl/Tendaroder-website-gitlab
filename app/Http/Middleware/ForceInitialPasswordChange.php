<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The backstop for an account that still carries its initial password.
 *
 * The Web Manager sets the first password of the accounts it creates and
 * resets; the account must replace it at its first sign-in
 * (concept/pages/web-manager.md:123). This middleware sends a flagged
 * account to the change screen before anything else, so the rest of the
 * application is unreachable until the password is replaced.
 *
 * The change screen itself, the exit and the two-factor routes stay
 * reachable: an account that could not leave would be trapped.
 */
class ForceInitialPasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->mustChangePassword()) {
            return $next($request);
        }

        if ($request->routeIs('password.awal.*') || $request->routeIs('logout') || $request->routeIs('two-factor.*')) {
            return $next($request);
        }

        return redirect()->route('password.awal.edit');
    }
}
