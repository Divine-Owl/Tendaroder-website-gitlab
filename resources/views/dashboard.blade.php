<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($title) }} — {{ config('app.name') }}</title>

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
            {{-- The review-mode banner: a Web Manager reads this page with
                 redacted data, and says so before the first block. --}}
            @if ($review)
                @include('partials.review-banner', ['banner' => $copy['reviewBanner']])
            @endif

            {{-- The header: the greeting, the role line and the Staff's own
                 sub-class. Every line is the page's own copy, shown with its
                 English companion beneath. --}}
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">
                    {{ tval($copy['greeting']) }}{{ $account->nama }}
                </h1>

                <p class="mt-3 text-base text-ink-70">{{ tval($roleLine) }}</p>

                @if ($subClassLine !== null)
                    <p class="mt-3 text-base text-ink-70">{{ tval($subClassLine) }}</p>
                @endif
            </header>

            {{-- The module navigation: the house's cross-module links, as caps
                 text, one row. Each link is cut by its own gate, and the
                 Laporan link follows the toggle, not the module. --}}
            <nav class="mt-8 flex flex-wrap items-center gap-4 border-b border-hairline pb-4" aria-label="{{ tval($copy['navLabel']) }}">
                @foreach ($nav as $link)
                    @if ($link['route'] === 'content.index')
                        <span class="h-5 w-px bg-hairline" aria-hidden="true"></span>
                    @endif
                    @php $linkActive = request()->routeIs($link['route'], explode('.', $link['route'])[0].'.*'); @endphp
                    <a href="{{ route($link['route']) }}"
                       @if ($linkActive) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em]',
                           'focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2',
                           $linkActive ? 'font-semibold text-brand-blue underline decoration-2 underline-offset-4' : 'hover:text-brand-blue focus-visible:text-brand-blue',
                       ])>
                        {{ tval($link['label']) }}
                    </a>
                @endforeach
            </nav>

            {{-- The Today strip: the day's one line of figures, the large
                 Didone number over its caps label. Every figure that has a
                 register opens it; the events of the day are the one figure
                 without a request of its own, so it shares the event
                 register. --}}
            @if ($strip !== [])
            <section class="dash-section" id="hari-ini" aria-labelledby="hari-ini-label">
                <h2 id="hari-ini-label" class="dash-eyebrow">{{ tval($copy['today']) }}</h2>

                <div class="mt-10 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($strip as $figure)
                        <div class="border-t border-hairline pt-5">
                            <p class="dash-kpi">
                                <a href="{{ $figure['url'] }}"
                                   class="underline decoration-1 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $figure['count'] }}
                                    <span class="sr-only">— {{ tval($figure['label']) }}</span>
                                </a>
                            </p>

                            <p class="dash-eyebrow mt-4">{{ tval($figure['label']) }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif

            {{-- The action queue: the same rows as the strip, read once, each
                 row a link into the register that holds the waiting items. An
                 empty queue keeps its row, in the house's own phrase. --}}
            <div class="grid gap-x-16 xl:grid-cols-2">
            @if ($queue !== [])
            <section class="dash-section border-t border-hairline" id="antrean" aria-labelledby="antrean-label">
                <h2 id="antrean-label" class="dash-eyebrow">{{ tval($copy['queue']) }}</h2>

                <ul class="mt-8">
                    @foreach ($queue as $row)
                        <li class="flex flex-wrap items-baseline justify-between gap-4 border-b border-hairline py-6">
                            <span class="dash-body">{{ tval($row['label']) }}</span>

                            @if ($row['count'] > 0)
                                <a href="{{ $row['url'] }}"
                                   class="font-display text-2xl tabular-nums underline decoration-1 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $row['count'] }}
                                    <span class="sr-only">— {{ tval($row['label']) }}</span>
                                </a>
                            @else
                                <span class="dash-body text-ink-70">{{ tval($copy['queueEmpty']) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
            @endif

            {{-- The budget meter: one bar, its percentage printed beside it,
                 and the register's three figures beneath. The figures and the
                 bar both come from `Metrics::budget()`, so the meter and the
                 ledger cannot drift. --}}
            @if ($budget !== null)
            <section class="dash-section border-t border-hairline" aria-labelledby="anggaran-label">
                <h2 id="anggaran-label" class="dash-eyebrow">{{ tval($copy['budgetingCard']) }}</h2>

                <div class="mt-10">
                    <x-chart.meter
                        :percent="$budget['percent']"
                        :value="$budget['realisasi']"
                        :total="$budget['anggaran']"
                        :over="$budget['over']"
                        :format="$moneyFormat"
                        :label="tval($copy['budgetMeter'])" />
                </div>

                <dl class="mt-12 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-3">
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['budgetAnggaran']) }}</dt>
                        <dd class="mt-4 font-display text-[26px] leading-none tabular-nums [overflow-wrap:anywhere]">{{ $rupiah($budget['anggaran']) }}</dd>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['budgetRealisasi']) }}</dt>
                        <dd class="mt-4 font-display text-[26px] leading-none tabular-nums [overflow-wrap:anywhere]">{{ $rupiah($budget['realisasi']) }}</dd>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['budgetSisa']) }}</dt>
                        <dd class="mt-4 font-display text-[26px] leading-none tabular-nums [overflow-wrap:anywhere]">{{ $rupiah($budget['sisa']) }}</dd>
                    </div>
                </dl>
            </section>
            @endif
            </div>

            {{-- The five nearest events: today and onward, ordered by their
                 date, a truncated presentation of the register, not a
                 duplicate of its filters or its pagination. --}}
            <div class="grid gap-x-16 xl:grid-cols-[1.7fr_1fr]">
            @if ($events->isNotEmpty())
            <section class="dash-section border-t border-hairline" aria-labelledby="events-label">
                <h2 id="events-label" class="dash-eyebrow">{{ tval($copy['events']) }}</h2>

                <ul class="mt-8">
                    @foreach ($events as $event)
                        <li class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline py-6">
                            <div>
                                <p class="dash-body">{{ $event->nama_event }}</p>
                                <p class="mt-2 text-base text-ink-70">
                                    {{ \App\Support\Tanggal::panjang($event->tanggal_event) }} · {{ $event->lokasi }}
                                </p>
                            </div>

                            <div class="flex items-center gap-4">
                                <a href="{{ route('events.show', $event) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ tval($copy['eventsView']) }}</a>

                                {{-- The chip always carries its text: colour is
                                     never the only signal. --}}
                                <span @class([
                                    'border border-hairline px-2 py-1',
                                    $event->status_event->tone(),
                                ])>{{ tval($event->status_event->label()) }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-8">
                    <a href="{{ route('events.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['eventsSeeAll']) }}
                    </a>
                </p>
            </section>
            @endif

            {{-- The vendor pulse: the one vendor figure of the day — the
                 relations waiting for approval — with its register. --}}
            @if ($vendors !== null)
            <section class="dash-section border-t border-hairline" aria-labelledby="vendor-label">
                <h2 id="vendor-label" class="dash-eyebrow">{{ tval($copy['vendorPulse']) }}</h2>

                <p class="dash-kpi mt-10">
                    <a href="{{ route('vendors.index') }}"
                       class="underline decoration-1 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $vendors }}
                        <span class="sr-only">— {{ tval($copy['queueVendors']) }}</span>
                    </a>
                </p>

                <p class="dash-eyebrow mt-4">{{ tval($copy['queueVendors']) }}</p>

                <p class="mt-8">
                    <a href="{{ route('vendors.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['vendorSeeAll']) }}
                    </a>
                </p>
            </div>
            </section>
            @endif
        </main>
    </body>
</html>
