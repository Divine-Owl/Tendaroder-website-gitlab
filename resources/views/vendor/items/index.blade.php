{{-- The vendor's own catalogue items (`/vendor/items`).

     Hero-less operand screen: the vendor reads the items it has filed and
     edits or deactivates one. Every string comes from the controller's COPY
     map through `tval()`, so the page is bilingual without a second
     template. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($copy['title']) }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval(['id' => 'Lewati ke konten', 'en' => 'Skip to content']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            {{-- The review-mode banner: a Web Manager reads this list with a
                 representative vendor's redacted data, and says so first. --}}
            @if ($review)
                @include('partials.review-banner', ['banner' => $copy['reviewBanner']])
            @endif

            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                        {{ $review ? tval(['id' => 'Web Manager', 'en' => 'Web Manager']) : tval(\App\Enums\Role::Vendor->label()) }}
                    </p>
                    <h1 class="mt-2 text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                    <p class="mt-3 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
                </div>

                {{-- The add control is the vendor's own action: in review mode
                     it is not rendered at all. --}}
                @unless ($review)
                    <a
                        href="{{ route('vendor.items.create') }}"
                        class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['addItem']) }}
                    </a>
                @endunless
            </header>

            {{-- The status tabs: hairline filter buttons, the active one
                 filled ink-on-ivory. Unknown tabs resolve to All server-side. --}}
            <nav class="mt-8 flex flex-wrap items-stretch border-b border-hairline" aria-label="{{ tval($copy['tabAll']) }}">
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('vendor.items.index', array_filter([
                            'tab' => $key !== '' ? $key : null,
                            'cari' => $cari !== '' ? $cari : null,
                        ])) }}"
                        aria-current="{{ $tab === $key ? 'page' : null }}"
                        @class([
                            'inline-flex min-h-[44px] items-center justify-center px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink transition-colors',
                            $tab === $key ? 'bg-ink text-ivory' : 'text-ink hover:bg-ink/5 hover:text-ink',
                        ])
                    >
                        {{ tval($label) }}
                    </a>
                @endforeach
            </nav>

            {{-- The search bar: composes with the active tab, which the
                 hidden input carries into the next search. --}}
            <form method="GET" action="{{ route('vendor.items.index') }}" class="mt-6 flex flex-wrap items-center gap-3" role="search">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="cari" class="text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['searchLabel']) }}</label>
                <input
                    id="cari"
                    type="search"
                    name="cari"
                    value="{{ $cari }}"
                    placeholder="{{ tval($copy['searchPlaceholder']) }}"
                    class="min-h-[44px] w-full border border-hairline rounded-none px-3 py-2 text-base sm:max-w-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ tval($copy['searchLabel']) }}
                </button>
            </form>

            @if ($items->isEmpty())
                @if (! empty($cari))
                    <p class="py-16 text-base text-ink-70">{{ tval(['id' => 'Tidak ada hasil untuk pencarian.', 'en' => 'No results for your search.']) }}</p>
                @else
                    <p class="py-16 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="mt-8 w-full border-collapse text-left" aria-label="{{ tval($copy['title']) }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colImage']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colName']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colCategory']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colDescription']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colJenis']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colPrice']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colAvailability']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colStatus']) }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colActions']) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                @php
                                    $price = $item->hargaTerendah();
                                    // The one money formatter of the screen:
                                    // review mode hands over the masked call,
                                    // so the page can print no real amount.
                                    $priceText = $review
                                        ? \App\Support\ReviewMode::money($price)
                                        : ($price === null ? '—' : 'Rp '.number_format($price, 0, ',', '.'));
                                @endphp
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 align-middle">
                                        @if ($item->media)
                                            <img
                                                src="{{ $item->media->url() }}"
                                                alt="{{ $item->media->alt_text ?? $item->nama }}"
                                                loading="lazy"
                                                class="h-16 w-20 border border-hairline object-cover"
                                            >
                                        @else
                                            <span class="inline-flex h-16 w-20 items-center justify-center border border-hairline px-2 text-[12px] uppercase tracking-[0.14em] text-ink">
                                                {{ tval($copy['noImage']) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span class="block max-w-[12rem] truncate" title="{{ $item->nama }}">{{ $item->nama }}</span>
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        {{ $item->category ? tval($item->category->label()) : tval($copy['noCategory']) }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px] text-ink-70">
                                        @if ($item->deskripsi)
                                            <span class="block max-w-xs truncate" title="{{ $item->deskripsi }}">{{ $item->deskripsi }}</span>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">{{ tval($item->jenis->label()) }}</td>
                                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                                        {{ $priceText }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span class="border border-hairline px-2 py-1">{{ tval($item->ketersediaan->label()) }}</span>
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span @class(['border border-hairline px-2 py-1', $statusTones[$item->status->value] ?? ''])>
                                            {{ tval($item->status->label()) }}
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        {{-- The edit and deactivate controls are
                                             the vendor's own actions: in review
                                             mode they are not rendered at all. --}}
                                        @unless ($review)
                                            <div class="flex flex-wrap items-center gap-2">
                                                <a
                                                    href="{{ route('vendor.items.edit', $item->getKey()) }}"
                                                    class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                >
                                                    {{ tval($copy['edit']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                </a>

                                                <form method="POST" action="{{ route('vendor.items.destroy', $item->getKey()) }}">
                                                    @csrf
                                                    @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                                    @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust hover:bg-rust hover:text-ivory"
                                                    >
                                                        {{ tval($copy['deactivate']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                    </button>
                                                </form>
                                            </div>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if (session('notice'))
                <div role="status" class="mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('vendor.dashboard') }}" class="underline decoration-hairline underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['backToPortal']) }}
                </a>
            </p>
        </main>

        <script>
            // The deactivate POST: disable the submit button while the request
            // is in flight so a double-click cannot post twice.
            (function () {
                document.querySelectorAll('form[method="POST"]').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        var submit = form.querySelector('button[type="submit"]');
                        if (submit) {
                            submit.disabled = true;
                            submit.setAttribute('aria-busy', 'true');
                        }
                    });
                });
            })();
        </script>
    </body>
</html>
