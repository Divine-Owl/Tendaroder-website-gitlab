<?php

namespace App\Http\Middleware;

use App\Support\RedirectMap;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The old site's URLs answer a permanent redirect
 * (concept/12-seo-content.md:146-148).
 *
 * The middleware runs before the router can answer a 404, so an old path
 * that is not a page of this site still leads to the nearest new page. The
 * map is read from the cache, so the hot path costs one array lookup.
 */
class RedirectOldSite
{
    /**
     * Answer the mapped paths, and let everything else through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only a visitor's request is redirected: a form's POST must reach
        // the screen it was sent to.
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');

        // The home page is never redirected, and neither is the
        // application's own paths.
        if ($path === '/' || $path === '') {
            return $next($request);
        }

        if (RedirectMap::isReserved($path)) {
            return $next($request);
        }

        // A path with an extension is a file the framework serves — an
        // asset, a download — and never a page of the old site.
        if (pathinfo($path, PATHINFO_EXTENSION) !== '') {
            return $next($request);
        }

        $target = RedirectMap::find($path);

        if ($target === null) {
            return $next($request);
        }

        return redirect()->to($target, 301);
    }
}
