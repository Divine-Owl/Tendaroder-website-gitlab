{{-- The pagination the report screens share.

     Hand-written on purpose: Laravel's default pagination views are rounded
     and shadowed, which the locked visual direction forbids. The caller
     supplies the paginator with the filters already appended, so a page
     change never loses the narrowing. --}}

@if ($paginator->hasPages())
    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
        @if ($paginator->onFirstPage())
            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                Sebelumnya
            </a>
        @endif

        @php
            // The window: the first and last page always, the current page
            // with its two neighbours. A long report must not paint a wall of
            // numbers.
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
            $window = [];

            for ($page = 1; $page <= $lastPage; $page++) {
                if ($page === 1 || $page === $lastPage || abs($page - $currentPage) <= 2) {
                    $window[] = $page;
                }
            }
        @endphp

        @foreach ($window as $index => $page)
            @if ($index > 0 && $page > $window[$index - 1] + 1)
                {{-- Pages were skipped: the ellipsis is the marker, not a
                     link to one of them. --}}
                <span aria-hidden="true" class="px-3 py-2 text-[13px] tabular-nums">…</span>
            @endif

            @if ($page === $currentPage)
                {{-- The current page is text, not a link: the absence of the
                     action is the signal, and `aria-current` names it. --}}
                <span aria-current="page" class="border border-hairline px-3 py-2 text-[13px] tabular-nums">
                    {{ $page }}
                </span>
            @else
                <a href="{{ $paginator->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $page }}
                </a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                Berikutnya
            </a>
        @else
            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">Berikutnya</span>
        @endif
    </nav>

    <p class="mt-2 text-base text-ink-70">
        Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
    </p>
    <p class="mt-1 text-base text-ink-70">
        Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
    </p>
@endif
