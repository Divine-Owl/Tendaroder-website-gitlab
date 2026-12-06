<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The theme preference (dark/light) as a server-side cookie.
 *
 * The public register's toggle is a no-JS form that posts here; the
 * controller sets a long-lived cookie and redirects back, and the layout
 * renders the `.dark` class from it. The internal register's JS fallback
 * posts here too (same route), so one mechanism covers both registers.
 */
class ThemeController extends Controller
{
    public function toggle(Request $request): RedirectResponse
    {
        $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';

        return back()->withCookie(
            cookie('tendaroder-theme', $theme, 60 * 24 * 365)
        );
    }
}
