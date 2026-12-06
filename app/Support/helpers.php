<?php

if (! function_exists('tval')) {
    /**
     * The locale-aware copy of a bilingual string.
     *
     * A "copy" is a small array keyed by locale — id first, en second,
     * e.g. `['id' => 'Halo', 'en' => 'Hello']`. This returns the value for
     * the active locale, falling back to Indonesian when that key is absent
     * (or the copy has no id at all), so no view ever crashes on a missing
     * translation.
     *
     * @param  array{id?: string, en?: string}  $copy
     */
    function tval(array $copy): string
    {
        return $copy[app()->getLocale()] ?? ($copy['id'] ?? '');
    }
}

if (! function_exists('homeDashboard')) {
    /**
     * The landing path for a signed-in account, by role. Unknown or staff
     * roles land on the shared dashboard; the owner, web manager, client and
     * vendor have their own.
     */
    function homeDashboard(): string
    {
        $role = Auth::user()?->role();

        return match ($role) {
            \App\Enums\Role::Owner => '/owner',
            \App\Enums\Role::WebManager => '/admin',
            \App\Enums\Role::Client => '/client',
            // A vendor account reaches its own portal — never the staff
            // dashboard (owner decision 2026-11-09).
            \App\Enums\Role::Vendor => '/vendor',
            default => '/dashboard',
        };
    }
}
