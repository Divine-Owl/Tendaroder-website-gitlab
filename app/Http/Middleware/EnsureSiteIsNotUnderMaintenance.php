<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Block public requests while the site is under maintenance
 * (concept/pages/web-manager.md:151-153, 204-207).
 *
 * The maintenance mode is a `SiteSetting`, not `php artisan down`: a setting
 * survives a crashed process, while the `.down` file would poison every later
 * request until manually removed.
 *
 * Internal access stays open: a signed-in account — including the Web Manager
 * who must be able to turn the mode off — passes through. The sign-in page,
 * the health check, the two-factor challenge and all storage/build assets are
 * also reachable without authentication, so the mode can be turned off from
 * the outside.
 */
class EnsureSiteIsNotUnderMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteSetting::get('situs.mode_pemeliharaan', false)) {
            return $next($request);
        }

        // A signed-in account is internal access and stays open.
        if ($request->user() !== null) {
            return $next($request);
        }

        // These paths stay open without authentication. The two-factor
        // paths are both exempt — the enrolment and the challenge — or an
        // account could not finish signing in while the mode is on.
        if ($request->is(
            'signin',
            'two-factor/*',
            'up',
            'storage/*',
            'build/*',
            'favicon.ico',
        )) {
            return $next($request);
        }

        return response()->view('errors.503', [
            'pesan' => SiteSetting::get('situs.pesan_pemeliharaan'),
        ], 503);
    }
}
