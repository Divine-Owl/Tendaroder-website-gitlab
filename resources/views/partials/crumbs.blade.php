{{-- The register's breadcrumb trail (internal register contract: ivory/ink,
     hairlines, 11/13px caps, bilingual ID-first/EN).
     Accepts an $items array: ['label' => ['id' => ..., 'en' => ...],
     'route' => 'route.name']. The route is optional; an item without a route
     (or the last item) renders as plain text, the current page. --}}
@props(['items' => []])

<nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 border-b border-hairline pb-4">
    @foreach ($items as $item)
        <span class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
            @if (!empty($item['route']) && !$loop->last)
                <a
                    href="{{ route($item['route']) }}"
                    title="{{ tval($item['label']) }}"
                    class="inline-flex min-h-[44px] items-center underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >{{ tval($item['label']) }}</a>
            @else
                <span aria-current="page">{{ tval($item['label']) }}</span>
            @endif
        </span>

        @unless ($loop->last)
            <span class="text-[13px] text-ink-70">/</span>
        @endunless
    @endforeach
</nav>
