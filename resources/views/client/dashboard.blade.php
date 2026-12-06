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
    <body class="min-h-screen bg-ivory font-sans text-ink py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="dash-page">
            {{-- The review-mode banner: a Web Manager reads this page with a
                 representative client's redacted data, and says so first. --}}
            @if ($review)
                @include('partials.review-banner', ['banner' => $copy['reviewBanner']])
            @endif

            <header class="border-b border-hairline pb-6">
                <div>
                    {{-- In review mode the visitor is the Web Manager, not the
                         client: greet them as the reviewer, not as the account. --}}
                    <h1 class="text-2xl font-medium">
                        @if ($review)
                            {{ $locale === 'en' ? 'Client dashboard preview' : 'Pratinjau dashboard Client' }}
                        @else
                            {{ tval($copy['greeting']) }}{{ \Illuminate\Support\Facades\Auth::user()?->nama ?: $email }}
                        @endif
                    </h1>
                    <p class="mt-2 text-base text-ink-70">{{ $email }}</p>
                </div>
            </header>

            {{-- The health strip: five figures over the Client's own events —
                 how many, what they plan, what is spent, what is left, and how
                 many carry no plan at all. --}}
            <section class="dash-section" aria-labelledby="kesehatan-anggaran">
                <h2 id="kesehatan-anggaran" class="dash-eyebrow">{{ tval($copy['health']) }}</h2>

                <div class="mt-10 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="border-t border-hairline pt-5">
                        <p class="dash-kpi">{{ $health['events'] }}</p>
                        <p class="dash-eyebrow mt-4">{{ tval($copy['kpiEvents']) }}</p>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <p class="dash-kpi">{{ $rupiah($health['anggaran']) }}</p>
                        <p class="dash-eyebrow mt-4">{{ tval($copy['kpiAnggaran']) }}</p>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <p class="dash-kpi">{{ $rupiah($health['realisasi']) }}</p>
                        <p class="dash-eyebrow mt-4">{{ tval($copy['kpiRealisasi']) }}</p>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <p class="dash-kpi">{{ $rupiah($health['sisa']) }}</p>
                        <p class="dash-eyebrow mt-4">{{ tval($copy['kpiSisa']) }}</p>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <p class="dash-kpi">{{ $health['noPlan'] }}</p>
                        <p class="dash-eyebrow mt-4">{{ tval($copy['kpiNoPlan']) }}</p>
                    </div>
                </div>
            </section>

            {{-- The usage chart: one bar per event on a shared 0–100% axis.
                 An event with no plan is not drawn as a 0% bar — it is listed
                 in its own marked row beneath, because "no plan" and "nothing
                 spent" are two different sentences. --}}
            @if ($events->isEmpty())
                <section class="dash-section border-t border-hairline" aria-labelledby="pemakaian-anggaran">
                    <h2 id="pemakaian-anggaran" class="dash-eyebrow">{{ tval($copy['usage']) }}</h2>

                    <div class="py-16">
                        <p class="dash-body text-ink-70">{{ tval($copy['noBudgets']) }}</p>

                        <p class="mt-6">
                            <a href="{{ route('booking') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ tval($copy['orderHere']) }}
                            </a>
                        </p>
                    </div>
                </section>
            @else
                <section class="dash-section border-t border-hairline" aria-labelledby="pemakaian-anggaran">
                    <h2 id="pemakaian-anggaran" class="dash-eyebrow">{{ tval($copy['usage']) }}</h2>

                    <div class="mt-10 dash-blocks">
                        <x-chart.bars
                            :rows="$usage"
                            :max="100"
                            format="raw"
                            :label="tval($copy['usage'])"
                            aria-describedby="anggaran-event" />

                        <div>
                            <p class="dash-body text-ink-70">{{ tval($copy['usageNote']) }}</p>
                        </div>

                        {{-- The events without a plan: a marked row each, never
                             a 0% bar. --}}
                        @if ($noPlan !== [])
                            <div>
                                <h3 class="dash-eyebrow">{{ tval($copy['noPlan']) }}</h3>

                                <ul class="mt-6">
                                    @foreach ($noPlan as $name)
                                        <li class="flex flex-wrap items-baseline justify-between gap-4 border-b border-hairline py-5">
                                            <span class="dash-body">{{ $name }}</span>
                                            <span class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                                {{ tval($copy['noPlanEvent']) }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Pemesanan saya: every order the Client submitted, newest first,
                 with its estimate. The status and the requested items are
                 read-only, so this section holds a table and never renders a
                 form. --}}
            <section class="dash-section border-t border-hairline" aria-labelledby="pemesanan-saya">
                <h2 id="pemesanan-saya" class="dash-eyebrow">{{ tval($copy['orders']) }}</h2>

                @if ($orders->isEmpty())
                    <div class="py-16">
                        <p class="dash-body text-ink-70">{{ tval($copy['noOrders']) }}</p>

                        <p class="mt-6">
                            <a href="{{ route('booking') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ tval($copy['orderHere']) }}
                            </a>
                        </p>
                    </div>
                @else
                    <div class="mt-10 overflow-x-auto">
                    <table class="w-full border-collapse text-left" aria-label="{{ tval($copy['ordersLabel']) }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colId']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colOrderName']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSubmitted']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colEventDate']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colLocation']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colStatus']) }}</th>
                                <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colEstimate']) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">#{{ $order->id }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        @if ($order->event)
                                            {{ $order->event->nama_event }}
                                        @elseif ($order->jenis->value === 'pemesanan')
                                            {{ $order->jenis_acara ? tval($order->jenis_acara->label()) : '—' }}
                                        @else
                                            {{ $order->topik }}
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $tanggal($order->created_at) }}</td>
                                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $tanggal($order->tanggal_acara) }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $order->lokasi ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span @class([
                                            'inline-flex items-center rounded-full border border-hairline px-3 py-1 text-[12px] uppercase tracking-[0.08em]',
                                            $order->status->tone(),
                                        ])>{{ tval($order->status->label()) }}</span>
                                    </td>
                                    {{-- The estimate the Client saw when ordering: the
                                         order's own sum, through the one home of it. --}}
                                    <td class="py-3 text-right text-[13px] tabular-nums">{{ $rupiah($order->estimasi()) }}</td>
                                </tr>

                                {{-- The requested items, read-only: their snapshot name,
                                     their tier, quantity, example price and total, and
                                     the line's estimate. --}}
                                @if ($order->items->isNotEmpty())
                                    <tr>
                                        <td colspan="7" class="pt-6 pb-2">
                                            <table class="w-full border-collapse text-left" aria-label="{{ tval($copy['itemsLabel']) }}">
                                                <thead>
                                                    <tr class="border-b border-hairline">
                                                        <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colItemName']) }}</th>
                                                        <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colTier']) }}</th>
                                                        <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colQuantity']) }}</th>
                                                        <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSamplePrice']) }}</th>
                                                        <th scope="col" class="py-2 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colTotal']) }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($order->items as $item)
                                                        <tr class="border-b border-hairline">
                                                            <td class="py-2 pr-4 text-[13px]">{{ $item->nama_item }}</td>
                                                            <td class="py-2 pr-4 text-right text-[13px]">{{ $item->tier ?? '—' }}</td>
                                                            <td class="py-2 pr-4 text-right text-[13px] tabular-nums">{{ $item->jumlah }}</td>
                                                            <td class="py-2 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($item->harga_contoh ?? 0) }}</td>
                                                            <td class="py-2 text-right text-[13px] tabular-nums">{{ $rupiah($item->hargaTotal() ?? 0) }}</td>
                                                        </tr>
                                                    @endforeach

                                                    <tr>
                                                        <td colspan="4" class="py-2 pr-4 text-right text-[13px] uppercase tracking-[0.14em]">
                                                            {{ tval($copy['colEstimate']) }}
                                                        </td>
                                                        <td class="py-2 text-right text-[13px] tabular-nums font-medium">
                                                            {{ $rupiah($order->estimasi()) }}
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    @if ($orders->hasPages())
                        {{-- Hand-written on purpose: Laravel's default pagination
                             views are rounded and shadowed, which the locked
                             visual direction forbids. --}}
                        <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="{{ tval($copy['pagination']) }}">
                            @if ($orders->onFirstPage())
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['previous']) }}</span>
                            @else
                                <a href="{{ $orders->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ tval($copy['previous']) }}
                                </a>
                            @endif

                            @php
                                // The window: the first and last page always, the
                                // current page with its two neighbours. A long
                                // register must not paint a wall of numbers.
                                $currentPage = $orders->currentPage();
                                $lastPage = $orders->lastPage();
                                $window = [];

                                for ($page = 1; $page <= $lastPage; $page++) {
                                    if ($page === 1 || $page === $lastPage || abs($page - $currentPage) <= 2) {
                                        $window[] = $page;
                                    }
                                }
                            @endphp

                            @foreach ($window as $index => $page)
                                @if ($index > 0 && $page > $window[$index - 1] + 1)
                                    {{-- Pages were skipped: the ellipsis is the
                                         marker, not a link to one of them. --}}
                                    <span aria-hidden="true" class="px-3 py-2 text-[13px] tabular-nums">…</span>
                                @endif

                                @if ($page === $currentPage)
                                    <span aria-current="page" class="border border-hairline px-3 py-2 text-[13px] tabular-nums">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $orders->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($orders->hasMorePages())
                                <a href="{{ $orders->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ tval($copy['next']) }}
                                </a>
                            @else
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['next']) }}</span>
                            @endif
                        </nav>

                        <p class="mt-2 text-base text-ink-70">
                            {{ strtr(tval($copy['pageLine']), [':current' => (string) $orders->currentPage(), ':last' => (string) $orders->lastPage()]) }}
                        </p>
                    @endif
                @endif
            </section>

            {{-- Ringkasan anggaran: one compact row per event of the signed-in
                 Client — and the usage chart's own data fallback, which the
                 chart points at with `aria-describedby`. --}}
            <section class="dash-section border-t border-hairline" aria-labelledby="ringkasan-anggaran">
                <h2 id="ringkasan-anggaran" class="dash-eyebrow">{{ tval($copy['budgets']) }}</h2>

                @if ($events->isEmpty())
                    <div class="py-16">
                        <p class="dash-body text-ink-70">{{ tval($copy['noBudgets']) }}</p>

                        <p class="mt-6">
                            <a href="{{ route('booking') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ tval($copy['orderHere']) }}
                            </a>
                        </p>
                    </div>
                @else
                    <div class="mt-10 overflow-x-auto">
                        <table id="anggaran-event" class="w-full border-collapse text-left tabular-nums">
                            <caption class="sr-only">{{ tval($copy['budgetsLabel']) }}</caption>
                            <thead>
                                <tr class="border-b border-hairline">
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colEvent']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colAnggaran']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colRealisasi']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSisa']) }}</th>
                                    <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colPercent']) }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($eventRows as $row)
                                    <tr class="border-b border-hairline">
                                        <th scope="row" class="py-4 pr-4 text-left text-[15px] font-normal">{{ $row['name'] }}</th>
                                        <td class="py-4 pr-4 text-right text-[15px]">{{ $row['anggaran'] === null ? tval($copy['empty']) : $rupiah($row['anggaran']) }}</td>
                                        <td class="py-4 pr-4 text-right text-[15px]">{{ $row['realisasi'] === null ? tval($copy['empty']) : $rupiah($row['realisasi']) }}</td>
                                        <td class="py-4 pr-4 text-right text-[15px]">{{ $row['sisa'] === null ? tval($copy['empty']) : $rupiah($row['sisa']) }}</td>
                                        <td class="py-4 text-right text-[15px]">
                                            @if ($row['percent'] === null)
                                                <span class="text-ink-70">{{ tval($copy['noPlan']) }}</span>
                                            @else
                                                {{ $row['percent'] }}
                                                @if ($row['over'])
                                                    <span class="ml-2 text-[13px] uppercase tracking-[0.14em]" style="color: var(--color-rust)">{{ tval($copy['over']) }}</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </main>
    </body>
</html>
