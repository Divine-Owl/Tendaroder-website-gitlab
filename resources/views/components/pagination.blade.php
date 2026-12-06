{{-- The pagination the register and report screens share.

     Wraps Laravel's paginator (concept/11-ui-visual-direction.md): hairline
     box, tabular page numbers, prev/next with 44px targets, `aria-current`
     on the active page, no radius. On mobile the numeric window collapses to
     the previous/next pair plus a current/total marker.

     Hand-written rather than Laravel's defaults on purpose: the framework's
     views are rounded and shadowed, which the locked visual direction
     forbids. The caller supplies the paginator with the filters already
     appended, so a page change never loses the narrowing. --}}

@props(['paginator'])

@php
    // Optional fragment navigation: when the caller passes `data-fragment-target`,
    // each page link becomes a `data-fragment-link` that swaps that target
    // container in place (see resources/js/app.js). Without it, the links
    // navigate normally, so every existing caller is unchanged.
    $fragmentTarget = $attributes->get('data-fragment-target');
@endphp

@if ($paginator->hasPages())
    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="{{ $locale === 'en' ? 'Pagination' : 'Navigasi halaman' }}">
        @if ($paginator->onFirstPage())
            <span class="inline-flex min-h-11 items-center px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex min-h-11 items-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em]"
               @if ($fragmentTarget) data-fragment-link data-fragment-target="{{ $fragmentTarget }}" @endif>
                {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
            </a>
        @endif

        @php
            // The window: the first and last page always, the current page
            // with its two neighbours. A long report must not paint a wall
            // of numbers.
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
            $window = [];

            for ($page = 1; $page <= $lastPage; $page++) {
                if ($page === 1 || $page === $lastPage || abs($page - $currentPage) <= 2) {
                    $window[] = $page;
                }
            }
        @endphp

        {{-- The numeric window: hidden on mobile, where only the previous/next
             pair and the current/total marker remain. --}}
        <span class="hidden items-center gap-2 sm:flex">
            @foreach ($window as $index => $page)
                @if ($index > 0 && $page > $window[$index - 1] + 1)
                    {{-- Pages were skipped: the ellipsis is the marker, not a
                         link to one of them. --}}
                    <span aria-hidden="true" class="px-3 py-2 text-[13px] tabular-nums">…</span>
                @endif

                @if ($page === $currentPage)
                    {{-- The current page is text, not a link: the absence of
                         the action is the signal, and `aria-current` names it. --}}
                    <span aria-current="page" class="inline-flex min-h-11 items-center border border-hairline px-3 py-2 text-[13px] tabular-nums">
                        {{ $page }}
                    </span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="inline-flex min-h-11 items-center border border-ink px-3 py-2 text-[13px] tabular-nums"
                       @if ($fragmentTarget) data-fragment-link data-fragment-target="{{ $fragmentTarget }}" @endif>
                        {{ $page }}
                    </a>
                @endif
            @endforeach
        </span>

        {{-- The mobile marker: current / total between the two arrows. --}}
        <span aria-current="page" class="text-[13px] tabular-nums sm:hidden">
            {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex min-h-11 items-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em]"
               @if ($fragmentTarget) data-fragment-link data-fragment-target="{{ $fragmentTarget }}" @endif>
                {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
            </a>
        @else
            <span class="inline-flex min-h-11 items-center px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
        @endif
    </nav>

    <p class="mt-2 text-base text-ink-70">
        {{ $locale === 'en' ? 'Page' : 'Halaman' }} {{ $paginator->currentPage() }} {{ $locale === 'en' ? 'of' : 'dari' }} {{ $paginator->lastPage() }}
    </p>
@endif
