<?php

use App\Http\Middleware\EnforceIdleTimeout;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureSiteIsNotUnderMaintenance;
use App\Http\Middleware\ForceInitialPasswordChange;
use App\Http\Middleware\RedirectOldSite;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ThrottleNotice;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only trust forwarded proxy headers when explicitly configured via
        // TRUSTED_PROXIES (e.g. a verified reverse proxy IP/CIDR, or `*` for
        // local ngrok tunnels). Never default to wildcard `*` in production
        // so clients cannot spoof X-Forwarded-For or X-Forwarded-Host.
        $trustedProxies = env('TRUSTED_PROXIES');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $middleware->trustProxies(
                at: trim($trustedProxies) === '*'
                    ? '*'
                    : array_map('trim', explode(',', $trustedProxies)),
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PROTO
                    | Request::HEADER_X_FORWARDED_PORT,
            );
        }

        // Both middlewares are appended to the `web` group, so every web
        // request passes through them — including the routes added later.
        // A backstop a future route can forget is not a backstop.
        //
        // The maintenance-mode check runs first among them: a guest must see
        // the public page, not a sign-in redirect, and a signed-in account
        // passes through so the mode can be turned off from
        // /admin/maintenance. It is appended rather than prepended because
        // it reads the session: a prepended middleware runs before the
        // session starts and would lock the Web Manager out of their own
        // screen.
        //
        // The account-status backstop runs next: a revoked account is logged
        // out on its status, not merely timed out. The forced first-password
        // change runs last of the three: an account that still carries its
        // initial password reaches the change screen and nothing else.
        $middleware->web(append: [
            EnsureSiteIsNotUnderMaintenance::class,
            EnsureAccountIsActive::class,
            EnforceIdleTimeout::class,
            ForceInitialPasswordChange::class,
        ]);

        // The old site's URLs answer a 301 (concept/12-seo-content.md:146-148).
        //
        // The middleware is **global**, not a member of the `web` group: a
        // group middleware is a route middleware, and the old site's URLs
        // match no route at all. A probe middleware proved it — an
        // unmatched path answered 404 without the group's header, while a
        // matched path carried it. The global stack runs before the router,
        // so the redirect happens before the router can 404 the request.
        $middleware->append(RedirectOldSite::class);

        // The security headers are global for the same reason as the old-site
        // redirect: every response — matched route or not — carries them.
        $middleware->append(SecurityHeaders::class);

        // The locale preference (id/en) comes from a cookie, so the
        // middleware lives in the `web` group: it must run after
        // `EncryptCookies` (the cookie value is encrypted) and after
        // `StartSession`, and every route that renders a view is a web
        // route. Separating it from the group would run it before the
        // cookie is decrypted, so the locale would never switch.
        $middleware->web(append: [
            LocaleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The initial password of an account-creation form never goes back
        // to the browser: the handler flashes the old input on a validation
        // failure, and these fields are not on the framework's own
        // exclusion list.
        $exceptions->dontFlash(['password_awal', 'password_awal_confirmation']);

        // A throttled request is answered with the bilingual notice: the
        // Indonesian line first, its English companion beneath it. The
        // framework's own 429 page says "Too Many Attempts." in English
        // only, and the limiter is invisible to the visitor.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            // A client that asked for JSON keeps the framework's JSON
            // answer; the bilingual page is for the browser.
            if ($request->expectsJson()) {
                return null;
            }

            return response()->view('errors.429', [
                'notice' => ThrottleNotice::copy(),
            ], 429, $exception->getHeaders());
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
