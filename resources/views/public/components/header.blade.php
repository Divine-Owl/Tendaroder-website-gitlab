{{-- The single, always-visible compact header (the "sticky" bar).
     The tall padded header is retired: the wordmark, the full menu, the
     email, the account control and the theme toggle all live in one
     hairline-bordered row that stays on screen.

     Mobile (<md): wordmark + hamburger; the disclosure panel carries the
     full menu, the account buttons, the email and the theme toggle. On
     lg the email and account buttons join the row. No JS — the menu is a
     native <details>/<summary> disclosure (concept/11-ui-visual-direction.md). --}}
@php
    $signedIn = auth()->check();
    $accountRoute = null;
    $accountLabel = ['id' => 'Dashboard', 'en' => 'Dashboard'];

    if ($signedIn) {
        $accountRoute = match (auth()->user()->peran?->value ?? null) {
            'owner' => 'owner.dashboard',
            'client' => 'client.dashboard',
            'web_manager' => 'admin.dashboard',
            'vendor' => 'vendor.dashboard',
            default => 'dashboard',
        };

        $accountLabel = match (auth()->user()->peran?->value ?? null) {
            'owner' => ['id' => 'Pemilik', 'en' => 'Owner'],
            'client' => ['id' => 'Klien', 'en' => 'Client'],
            'web_manager' => ['id' => 'Web Manager', 'en' => 'Web Manager'],
            'vendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
            default => ['id' => 'Dashboard', 'en' => 'Dashboard'],
        };
    }

    $themeDark = (string) request()->cookie('tendaroder-theme') === 'dark';

    // The language switch shows the TARGET locale. On Indonesian pages the
    // control reads "EN" and links to the English locale; on English pages
    // it reads "ID" and links back. The bilingual description lives on
    // `title`/`aria-label`, matching the theme toggle.
    $currentLocale = app()->getLocale();
    $targetLocale = $currentLocale === 'en' ? 'id' : 'en';
    $targetLabel = strtoupper($targetLocale);
    $langTitle = $currentLocale === 'en'
        ? ['id' => 'Ganti ke Bahasa Indonesia', 'en' => 'Switch to Indonesian']
        : ['id' => 'Ganti ke bahasa Inggris', 'en' => 'Switch to English'];

    // The guest sign-in / registration labels localize with the page locale
    // (EN pages show "Sign in"/"Register" instead of Masuk/Daftar).
    $signInLabel = ['id' => 'Masuk', 'en' => 'Sign in'];
    $registerLabel = ['id' => 'Daftar', 'en' => 'Register'];
@endphp
<header class="sticky-header bg-ivory">
    <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-x-6 px-6 py-2">
        <a href="{{ route('home') }}"
            class="block shrink-0 min-h-[44px] items-center motion-safe:transition-opacity motion-safe:duration-200 motion-safe:ease-out hover:opacity-80 focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
            aria-label="PT Tenda Roder Indonesia — Beranda / Home">
            <span class="brand-logo block">
                {!! preg_replace('/<svg/', '<svg id="brand-logo-header"', file_get_contents(public_path('img/logo_no-text.svg')), 1) !!}
            </span>
        </a>

        <nav aria-label="Menu utama / Main menu" class="hidden items-center gap-x-3 lg:flex">
            @php
                // The 9 menu entries are grouped into three categorized dropdowns
                // (Katalog, Cerita, Perusahaan); the leftover entries (Beranda)
                // stay flat text links. Groups reference route names so labels
                // and order follow the configured $site['menu'].
                $navGroups = [
                    ['label' => ['id' => 'Katalog', 'en' => 'Catalogue'], 'routes' => ['catalogue.index', 'calculator.index', 'promotions.index']],
                    ['label' => ['id' => 'Cerita', 'en' => 'Stories'], 'routes' => ['gallery.index', 'testimonials.index', 'blog.index']],
                    ['label' => ['id' => 'Perusahaan', 'en' => 'Company'], 'routes' => ['about', 'areas.index', 'contact']],
                ];
                $flatNav = [];
                $dropNavs = [];
                foreach ($site['menu'] as $item) {
                    $placed = false;
                    foreach ($navGroups as $key => $g) {
                        if (in_array($item['route'], $g['routes'], true)) {
                            $dropNavs[$key]['label'] = $g['label'];
                            $dropNavs[$key]['routes'] = $g['routes'];
                            $dropNavs[$key]['items'][] = $item;
                            $placed = true;
                            break;
                        }
                    }
                    if (! $placed) {
                        $flatNav[] = $item;
                    }
                }
            @endphp

            {{-- The wordmark already links home, so "Beranda" is dropped from
                 the nav entirely (desktop and drawer). --}}

            @foreach ($dropNavs as $group)
                @php
                    $parentActive = collect($group['items'])
                        ->contains(fn ($item) => request()->routeIs($item['route'], explode('.', $item['route'])[0].'.*'));
                @endphp
                <x-dropdown
                    :label="tval($group['label'])"
                    align="left"
                    :active="$parentActive">
                    @foreach ($group['items'] as $item)
                        @php
                            $itemActive = request()->routeIs($item['route'], explode('.', $item['route'])[0].'.*');
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($itemActive) aria-current="page" @endif
                            @class([
                                'group/item inline-flex min-h-[44px] items-center gap-2 px-4 text-[13px] uppercase tracking-[0.14em] motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out',
                                'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                                $itemActive ? 'text-brand-blue' : 'hover:text-brand-blue focus-visible:text-brand-blue',
                            ])>
                            <span>{{ $item['label'] }}</span>
                            <span aria-hidden="true" @class([
                                'motion-safe:transition-all motion-safe:duration-200 motion-safe:ease-out',
                                $itemActive ? 'opacity-100' : 'opacity-0 -translate-x-1 group-hover/item:opacity-100 group-hover/item:translate-x-0 group-focus-within/item:opacity-100 group-focus-within/item:translate-x-0',
                            ])>→</span>
                        </a>
                    @endforeach
                </x-dropdown>
            @endforeach
        </nav>

        <div class="flex items-center gap-x-3">
            <div class="hidden items-center gap-x-3 lg:flex">
                @auth
                    <x-button href="{{ route($accountRoute) }}" variant="secondary" title="{{ tval($accountLabel) }}">
                        {{ tval($accountLabel) }}
                    </x-button>
                @else
                    <x-button href="{{ route('login') }}" variant="secondary" title="{{ tval($signInLabel) }}">{{ tval($signInLabel) }}</x-button>
                    <x-button href="{{ route('register') }}" variant="secondary" title="{{ tval($registerLabel) }}">{{ tval($registerLabel) }}</x-button>
                @endauth
            </div>

            {{-- WCAG 2.5.3 (Label in Name): the accessible name must contain
                 the visible token ("EN"/"ID"), so it leads with it. --}}
            <a href="{{ route('locale.set', ['locale' => $targetLocale]) }}"
                class="hidden min-h-[44px] items-center border border-hairline px-3 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink lg:inline-flex"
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
                    {{-- Stroke-based sun: the rays are zero-area subpaths, so
                         they only paint as strokes, never as a fill. --}}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="h-4 w-4">
                        <circle cx="12" cy="12" r="4"/>
                        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
                    </svg>
                @endif
            </a>

            <nav aria-label="Menu seluler / Mobile menu" class="lg:hidden">
                <details class="group">
                    <summary class="inline-flex h-11 w-11 cursor-pointer list-none items-center justify-center focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2 [&::-webkit-details-marker]:hidden">
                        <span class="sr-only">Menu / Menu</span>
                        <span class="flex flex-col gap-[5px]" aria-hidden="true">
                            <span class="block h-[2px] w-5 bg-ink motion-safe:transition-transform motion-safe:duration-200 group-open:translate-y-[7px] group-open:rotate-45"></span>
                            <span class="block h-[2px] w-5 bg-ink motion-safe:transition-opacity motion-safe:duration-200 group-open:opacity-0"></span>
                            <span class="block h-[2px] w-5 bg-ink motion-safe:transition-transform motion-safe:duration-200 group-open:-translate-y-[7px] group-open:-rotate-45"></span>
                        </span>
                    </summary>
                    <ul class="absolute inset-x-0 top-full z-40 flex flex-col items-start gap-y-2 border-b border-hairline bg-ivory px-6 pb-6">
                        @foreach ($site['menu'] as $item)
                            @if ($item['route'] === 'home')
                                @continue
                            @endif
                            @php $itemActive = request()->routeIs($item['route'], explode('.', $item['route'])[0].'.*'); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   @if ($itemActive) aria-current="page" @endif
                                   @class([
                                       'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out',
                                       'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                                       $itemActive ? 'text-brand-blue' : 'hover:text-ink-70 focus-visible:text-ink-70',
                                   ])>
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach

                        <li class="mt-2 w-full border-t border-hairline pt-4">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                @auth
                                    <a href="{{ route($accountRoute) }}" title="{{ tval($accountLabel) }}"
                                       class="inline-flex min-h-[44px] items-center border border-hairline px-4 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ tval($accountLabel) }}
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" title="{{ tval($signInLabel) }}"
                                       class="inline-flex min-h-[44px] items-center border border-hairline px-4 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ tval($signInLabel) }}
                                    </a>
                                    <a href="{{ route('register') }}" title="{{ tval($registerLabel) }}"
                                       class="inline-flex min-h-[44px] items-center border border-hairline px-4 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ tval($registerLabel) }}
                                    </a>
                                @endauth
                                <a href="{{ route('locale.set', ['locale' => $targetLocale]) }}" title="{{ tval($langTitle) }}"
                                   aria-label="{{ $targetLabel }} — {{ tval($langTitle) }}"
                                   class="inline-flex min-h-[44px] items-center border border-hairline px-4 text-[13px] uppercase tracking-[0.14em] text-ink motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $targetLabel }}
                                </a>
                            </div>
                        </li>
                    </ul>
                </details>
            </nav>
        </div>
    </div>
</header>
