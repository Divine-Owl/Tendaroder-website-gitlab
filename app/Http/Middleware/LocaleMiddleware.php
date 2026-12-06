<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The active locale from the `tendaroder-locale` cookie.
 *
 * The locale is a server-side preference: the toggle link posts to
 * `locale.set`, the controller sets the cookie, and this middleware applies
 * it to the application before any view renders. The resolved locale is also
 * shared with every view as `$locale`, so a template can branch on it —
 * though copy should flow through the `tval()` helper.
 */
class LocaleMiddleware
{
    /**
     * Apply the cookie locale and share it with the views.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('tendaroder-locale');

        if (in_array($locale, ['id', 'en'], true)) {
            app()->setLocale($locale);
        }

        View::share('locale', app()->getLocale());

        return $next($request);
    }
}
