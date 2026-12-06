@php
    use App\Enums\EventStatus;

    $locale = app()->getLocale();
    $rupiah = $rupiah;

    // The paired bars share one rupiah axis: the largest plan sets it, so the
    // tracks are comparable and a bar that runs past its own track is an
    // overspend the eye can see.
    $maxPlan = collect($events)->max('anggaran') ?: 1;

    $statusSegments = [];
    $statusTones = [
        EventStatus::Direncanakan->value => 'muted',
        EventStatus::DalamPersiapan->value => 'forest',
        EventStatus::Berlangsung->value => 'ink',
        EventStatus::Selesai->value => 'forest',
        EventStatus::Ditolak->value => 'rust',
    ];

    foreach ($status as $key => $count) {
        $statusSegments[] = [
            'label' => tval(EventStatus::from($key)->label()),
            'count' => $count,
            'tone' => $statusTones[$key] ?? 'muted',
        ];
    }

    $percentLabel = $figures['percent'] === null
        ? '—'
        : rtrim(rtrim(number_format((float) $figures['percent'], 1, ',', '.'), '0'), ',') . '%';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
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
    <body class="min-h-screen bg-ivory font-sans text-ink">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ $locale === 'en' ? 'Skip to content' : 'Lewati ke konten' }}
        </a>

        @include('partials.sign-out')

        <main id="konten" class="dash-page">
            {{-- The review-mode banner: the Web Manager's read of this screen
                 is redacted data, and the page says so before anything else. --}}
            @if ($review)
                @include('partials.review-banner', ['banner' => $copy['reviewBanner']])
            @endif

            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-hairline pb-8">
                <div>
                    <h1 class="font-display text-[34px] leading-[1.1] tracking-[-0.02em]">{{ tval($title) }}</h1>
                    <p class="mt-3 text-[15px] text-ink-70">
                        {{ tval($copy['signedIn']) }}
                        <span class="font-medium text-ink">{{ \Illuminate\Support\Facades\Auth::user()?->nama }}</span>
                        <span class="ml-1 text-[13px] uppercase tracking-[0.14em]">{{ $review ? ($locale === 'en' ? 'review' : 'tinjauan') : 'Owner' }}</span>
                    </p>
                </div>
            </header>

            @include('partials.launchpad', ['legalPending' => $legalPending ?? false, 'helpRoute' => $helpRoute ?? null])

            {{-- The nav row: three screens that own the writes this page cannot. --}}
            <nav class="dash-section flex flex-wrap items-center gap-x-8 gap-y-2 border-b border-hairline py-5"
                 aria-label="{{ $locale === 'en' ? 'Owner navigation' : 'Navigasi owner' }}">
                @foreach ($nav as $link)
                    @php $linkActive = request()->getRequestUri() === $link['url']; @endphp
                    <a href="{{ $link['url'] }}"
                       @if ($linkActive) aria-current="page" @endif
                       @class([
                           'inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                           $linkActive ? 'border-b-2 border-ink text-ink' : 'text-ink-70 hover:text-ink',
                       ])>
                        {{ tval($link['label']) }}
                    </a>
                @endforeach
            </nav>

            {{-- 1 · The statement: both questions asked in one sentence. --}}
            <section class="dash-section">
                <p class="font-display max-w-[24ch] text-[clamp(24px,3.2vw,38px)] leading-[1.2] tracking-[-0.01em]">
                    {{ str_replace(
                        [':spend', ':plan'],
                        [$rupiah($figures['realisasi']), $rupiah($figures['anggaran'])],
                        tval($copy['plan']),
                    ) }}
                </p>
                <p class="mt-6 max-w-[60ch] text-[17px] leading-[1.65] text-ink-70">
                    {{ str_replace(
                        [':percent', ':pending'],
                        [$percentLabel, (string) $figures['pendingTotal']],
                        tval($copy['meta']),
                    ) }}
                </p>
            </section>

            {{-- 2 · Plan against spending, per event. --}}
            <section class="dash-section">
                <div class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-3">
                    <h2 class="dash-eyebrow">{{ tval($copy['perEvent']) }}</h2>
                    <a href="{{ route('reports.index', ['report' => 'budgeting']) }}"
                       class="text-[13px] uppercase tracking-[0.14em] underline underline-offset-4">
                        {{ tval($copy['reportsLink']) }}
                    </a>
                </div>

                <p class="mt-3 max-w-[62ch] text-[15px] leading-[1.6] text-ink-70">{{ tval($copy['perEventNote']) }}</p>

                @if ($events === [])
                    <p class="mt-8 text-[15px] text-ink-70">{{ tval($copy['emptyEvents']) }}</p>
                @else
                    <ul class="mt-8 flex flex-col gap-6" role="img"
                        aria-label="{{ tval($copy['perEvent']) }}: {{ collect($events)->map(fn ($e) => $e['name'] . ' ' . ($e['percent'] === null ? '—' : round($e['percent']) . '%'))->implode(', ') }}">
                        @foreach ($events as $event)
                            @php
                                $planWidth = $event['anggaran'] > 0 ? $event['anggaran'] / $maxPlan * 100 : 0;
                                $spendWidth = min(100, $event['realisasi'] / $maxPlan * 100);
                            @endphp
                            <li class="grid grid-cols-1 gap-x-8 gap-y-2 sm:grid-cols-[16rem_1fr_auto] sm:items-center">
                                <span class="text-[15px]">{{ $event['name'] }}</span>

                                <span aria-hidden="true" class="block h-3 w-full" style="background: var(--color-paper)">
                                    <span class="relative block h-full" style="width: {{ number_format($planWidth, 2, '.', '') }}%">
                                        <span class="block h-full"
                                              style="width: {{ $planWidth > 0 ? number_format(min(100, $spendWidth / $planWidth * 100), 2, '.', '') : 0 }}%; background: {{ $event['over'] ? 'var(--color-rust)' : 'var(--color-ink)' }}"></span>
                                    </span>
                                </span>

                                <span class="text-right text-[15px] tabular-nums">
                                    {{ $rupiah($event['realisasi']) }} <span class="text-ink-70">/ {{ $rupiah($event['anggaran']) }}</span>
                                    @if ($event['over'])
                                        <span class="ml-2 text-[13px] uppercase tracking-[0.14em]" style="color: var(--color-rust)">Melebihi</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <div aria-hidden="true" class="mt-4 flex justify-between border-t border-hairline pt-2 text-[13px] tabular-nums text-ink-70">
                        <span>{{ $rupiah(0) }}</span>
                        <span>{{ $rupiah((int) $maxPlan) }}</span>
                    </div>

                    <details class="mt-4 text-ink-70">
                        <summary class="inline-flex min-h-[44px] cursor-pointer items-center text-[13px] uppercase tracking-[0.14em]">
                            {{ $locale === 'en' ? 'Show the numbers' : 'Lihat angka' }}
                        </summary>
                        <table class="mt-2 w-full border-collapse text-left text-sm tabular-nums">
                            <caption class="sr-only">{{ tval($copy['perEvent']) }}</caption>
                            <thead>
                                <tr class="border-b border-hairline text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                    <th scope="col" class="py-2 pr-4 text-left font-normal">Event</th>
                                    <th scope="col" class="py-2 pr-4 text-right font-normal">{{ $locale === 'en' ? 'Plan' : 'Anggaran' }}</th>
                                    <th scope="col" class="py-2 pr-4 text-right font-normal">{{ $locale === 'en' ? 'Spent' : 'Realisasi' }}</th>
                                    <th scope="col" class="py-2 text-right font-normal">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($events as $event)
                                    <tr class="border-t border-hairline">
                                        <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">{{ $event['name'] }}</th>
                                        <td class="py-2 pr-4 text-right">{{ $rupiah($event['anggaran']) }}</td>
                                        <td class="py-2 pr-4 text-right">{{ $rupiah($event['realisasi']) }}</td>
                                        <td class="py-2 text-right">{{ $event['percent'] === null ? '—' : round($event['percent'], 1) . '%' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                @endif
            </section>

            {{-- 3 · The decisions, one line. --}}
            <div class="grid gap-x-16 xl:grid-cols-[1fr_1.4fr]">
            <section class="dash-section">
                <h2 class="dash-eyebrow">{{ tval($copy['decisions']) }}</h2>
                <p class="mt-5 flex flex-wrap items-baseline gap-x-8 gap-y-3 text-[17px]">
                    <span><span class="font-display text-[26px] tabular-nums">{{ str_pad((string) $pending['budgets'], 2, '0', STR_PAD_LEFT) }}</span> {{ tval($copy['decisions.budgets']) }}</span>
                    <span><span class="font-display text-[26px] tabular-nums">{{ str_pad((string) $pending['vendors'], 2, '0', STR_PAD_LEFT) }}</span> {{ tval($copy['decisions.vendors']) }}</span>
                    <span><span class="font-display text-[26px] tabular-nums">{{ str_pad((string) $pending['content'], 2, '0', STR_PAD_LEFT) }}</span> {{ tval($copy['decisions.content']) }}</span>
                    <a href="{{ route('owner.approvals.index') }}"
                       class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline underline-offset-4">
                        {{ tval($copy['open']) }}
                    </a>
                </p>
            </section>

            {{-- 4 · The exceptions: named rows, not a count. --}}
            <section class="dash-section">
                <h2 class="dash-eyebrow">{{ tval($copy['exceptions']) }}</h2>

                @if ($exceptions === [])
                    <p class="mt-5 text-[15px] text-ink-70">{{ tval($copy['noExceptions']) }}</p>
                @else
                    <ul class="mt-5 flex flex-col">
                        @foreach ($exceptions as $row)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-8 gap-y-2 border-b border-hairline py-4">
                                <span class="text-[15px]">
                                    {{ $row['event'] }} · {{ $row['category'] }}
                                    <span class="ml-2 text-[13px] uppercase tracking-[0.14em]" style="color: var(--color-rust)">
                                        {{ str_replace(':amount', $rupiah($row['amount']), tval($copy['exceptionRow'])) }}
                                    </span>
                                </span>
                                <a href="{{ route('reports.index', ['report' => 'budgeting']) }}"
                                   class="text-[13px] uppercase tracking-[0.14em] underline underline-offset-4">
                                    {{ tval($copy['reportsLink']) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            </div>

            {{-- 5 · Two quiet strips. --}}
            <div class="grid gap-x-16 xl:grid-cols-2">
            <section class="dash-section">
                <h2 class="dash-eyebrow">{{ tval($copy['statusStrip']) }}</h2>
                <div class="mt-6">
                    <x-chart.stack :segments="$statusSegments" :label="tval($copy['statusStrip'])" />
                </div>
            </section>

            <section class="dash-section">
                <h2 class="dash-eyebrow">{{ tval($copy['spendStrip']) }}</h2>
                <div class="mt-6">
                    <x-chart.spark :values="$spend" :format="$moneyFormat" :label="tval($copy['spendStrip'])" />
                </div>
            </section>
            </div>

            {{-- The five figures the screen carried before, kept as one quiet
                 ledger: the statement leads, the counts stay available. --}}
            <section class="dash-section">
                <h2 class="dash-eyebrow">{{ $locale === 'en' ? 'The ledger' : 'Buku besar' }}</h2>
                <dl class="mt-6 grid gap-x-10 gap-y-6 sm:grid-cols-3 lg:grid-cols-5">
                    <div data-figure="{{ tval($copy['event']) }}" class="border-t border-hairline pt-4">
                        <dt class="text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['event']) }}</dt>
                        <dd class="mt-2 font-display text-[28px] leading-none tabular-nums">{{ $figures['eventCount'] }}</dd>
                    </div>
                    <div data-figure="{{ tval($copy['vendor']) }}" class="border-t border-hairline pt-4">
                        <dt class="text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['vendor']) }}</dt>
                        <dd class="mt-2 font-display text-[28px] leading-none tabular-nums">{{ $figures['vendorCount'] }}</dd>
                    </div>
                    <div data-figure="{{ tval($copy['budget']) }}" class="border-t border-hairline pt-4">
                        <dt class="text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['budget']) }}</dt>
                        <dd class="mt-2 font-display text-[28px] leading-none tabular-nums">{{ $rupiah($figures['anggaran']) }}</dd>
                    </div>
                    <div data-figure="{{ tval($copy['spending']) }}" class="border-t border-hairline pt-4">
                        <dt class="text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['spending']) }}</dt>
                        <dd class="mt-2 font-display text-[28px] leading-none tabular-nums">{{ $rupiah($figures['realisasi']) }}</dd>
                    </div>
                    <div data-figure="{{ tval($copy['pending']) }}" class="border-t border-hairline pt-4">
                        <dt class="text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['pending']) }}</dt>
                        <dd class="mt-2 font-display text-[28px] leading-none tabular-nums">{{ $figures['pendingTotal'] }}</dd>
                    </div>
                </dl>
            </section>

            <p class="dash-section pb-16 text-[15px] text-ink-70">{{ tval($copy['readOnly']) }}</p>
        </main>
    </body>
</html>
