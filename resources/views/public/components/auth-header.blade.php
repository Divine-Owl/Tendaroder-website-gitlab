{{-- The compact header for the standalone auth screens (/signin, /register).

     Those views render their own <html>/<body> and receive neither `$site`
     nor the public layout, so this component reuses the real header's three
     identity controls — the wordmark (link home), the language switch and
     the theme toggle — and nothing else: no nav dropdowns, no account
     buttons, no footer.

     Differences from public/components/header.blade.php, both forced by the
     absence of a mobile drawer:
       - the language switch is visible at every width (the real header hides
         it below `lg` because the drawer carries it there);
       - there is no <nav>, so no second navigation landmark and no landmark
         name collision. The implicit banner role of the single <header> is
         the accessible name the screen reader announces.

     The theme toggle keeps `data-theme-toggle` and the sun/moon markup, so
     app.js enhances it exactly as it does in the real header. --}}
@php
    $themeDark = (string) request()->cookie('tendaroder-theme') === 'dark';

    // Same contract as the header: the switch shows the TARGET locale, and
    // the accessible name leads with that visible token (WCAG 2.5.3).
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'en' ? 'id' : 'en';
    $targetLabel = strtoupper($targetLocale);
    $langTitle = $currentLocale === 'en'
        ? ['id' => 'Ganti ke Bahasa Indonesia', 'en' => 'Switch to Indonesian']
        : ['id' => 'Ganti ke bahasa Inggris', 'en' => 'Switch to English'];
@endphp
<header class="sticky-header bg-ivory">
    <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-x-6 px-6 py-2">
        <a href="{{ route('home') }}"
            class="block shrink-0 min-h-[44px] items-center motion-safe:transition-opacity motion-safe:duration-200 motion-safe:ease-out hover:opacity-80 focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
            aria-label="PT Tenda Roder Indonesia — Beranda / Home">
            <span class="brand-logo block">
                {!! preg_replace('/<svg/', '<svg id="brand-logo-auth-header"', file_get_contents(public_path('img/logo_no-text.svg')), 1) !!}
            </span>
        </a>

        <div class="flex items-center gap-x-3">
            <a href="{{ route('locale.set', ['locale' => $targetLocale]) }}"
                class="inline-flex min-h-[44px] items-center border border-hairline px-3 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                title="{{ tval($langTitle) }}" aria-label="{{ $targetLabel }} — {{ tval($langTitle) }}">
                {{ $targetLabel }}
            </a>

            <a href="{{ route('theme.set', ['theme' => $themeDark ? 'light' : 'dark']) }}"
                class="inline-flex h-11 w-11 items-center justify-center border border-hairline text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                title="{{ $themeDark ? 'Terang / Light' : 'Gelap / Dark' }}"
                aria-label="{{ $themeDark ? 'Terang / Light' : 'Gelap / Dark' }}"
                aria-pressed="{{ $themeDark ? 'true' : 'false' }}"
                data-theme-toggle>
                @if ($themeDark)
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-4 w-4">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="h-4 w-4">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                @endif
            </a>
        </div>
    </div>
</header>
