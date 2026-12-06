<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * The language preference (id/en) as a server-side cookie.
 *
 * The toggle is a plain no-JS link (`/set-locale/{locale}`) — never a
 * form, so the public pages that promise "no form" keep that promise. The
 * controller sets a long-lived cookie (same ~1-year lifetime as the theme)
 * and redirects back, falling back to the home page when there is no
 * referring page.
 */
class LocaleController extends Controller
{
    public function set(string $locale): RedirectResponse
    {
        $locale = $locale === 'en' ? 'en' : 'id';

        return back(fallback: route('home'))->withCookie(
            cookie('tendaroder-locale', $locale, 60 * 24 * 365)
        );
    }
}
