{{-- The sign-out every internal page carries.

     A POST, never a link: the route requires a CSRF token, and a GET must not
     be able to end a session. Placed above the page header, aligned right, with
     enough top clearance for the floating theme control app.js injects.

     Rendered from the page's own locale — internal pages read the same cookie
     as the public register. --}}
{{-- `pt-14` clears the floating theme control app.js injects at the top-right
     (16px from the edge, 44px tall): at `pt-8` the two boxes overlapped. --}}
<div class="mx-auto flex w-full max-w-7xl items-center justify-end gap-6 px-5 pt-14 md:px-8">
    @if (Route::has('profile.edit'))
        <a href="{{ route('profile.edit') }}" class="btn-text hover:text-ink-70 focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
            {{ app()->getLocale() === 'en' ? 'Profile' : 'Profil' }}
        </a>
    @endif
    <form method="POST" action="{{ route('logout') }}">
        @csrf

        <button type="submit" class="btn-text hover:text-ink-70 focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2">
            {{ app()->getLocale() === 'en' ? 'Sign out' : 'Keluar' }}
        </button>
    </form>
</div>
