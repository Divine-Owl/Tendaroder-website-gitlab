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
    {{-- The dashboard reads in the comfortable register: `.dash-page` sets the
         column, `.dash-section` the generous vertical rhythm and `.dash-blocks`
         the gaps between blocks. The page breathes on purpose — the blocks
         below are separated by rules and air, never by a row of tight cards. --}}
    <body class="min-h-screen bg-ivory font-sans text-ink py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval($copy['skip']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="dash-page">
            <header class="border-b border-hairline pb-8">
                <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
            </header>

            {{-- The platform's seven screens, in two labelled rows. The row is
                 shared, so every `/admin` screen reads the same navigation. --}}
            <div class="mt-8">
                @include('web-manager.partials.admin-nav')
            </div>

            @if ($notice)
                <p class="mt-8 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            {{-- TINJAU UI — the three operational dashboards, opened in the
                 role's review mode: redacted names and money, the same layout.
                 There is no toggle here; the mode is a fact of the role. --}}
            @if ($reviewLinks !== [])
                <section class="mt-10 border-t border-hairline pt-6" id="tinjau-ui"
                         aria-labelledby="tinjau-ui-label">
                    <h2 id="tinjau-ui-label" class="dash-eyebrow">{{ tval($copy['reviewHeading']) }}</h2>

                    <p class="dash-body mt-3 max-w-[62ch] text-ink-70">{{ tval($copy['reviewNote']) }}</p>

                    <ul class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2">
                        @foreach ($reviewLinks as $link)
                            <li>
                                <a href="{{ $link['url'] }}"
                                   class="inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ tval($link['label']) }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- 1 · THE HEALTH LEDGER — what the platform holds, and what needs a
                 person. Each figure sits over its own caps label, separated by
                 a hairline rule: a figure always follows its label. --}}
            <section class="dash-section" id="kesehatan" aria-labelledby="kesehatan-label">
                <h2 id="kesehatan-label" class="dash-eyebrow">{{ tval($copy['healthHeading']) }}</h2>

                <dl class="mt-10 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- The media count. The figure opens the library it counts. --}}
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['kpiMedia']) }}</dt>
                        <dd class="dash-kpi mt-4">
                            <a href="{{ route('admin.media.index') }}"
                               class="relative underline decoration-1 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $mediaCount }}
                                <span class="sr-only">— {{ tval($copy['kpiMedia']) }}</span>
                            </a>
                        </dd>
                        {{-- The placeholder count the page has always carried: a
                             note under the figure it qualifies. --}}
                        <dd class="dash-body mt-3 text-ink-70">
                            {{ $contohCount }} {{ tval($copy['labelledPlaceholder']) }}
                        </dd>
                    </div>

                    {{-- The rows needing repair. The library has no query
                         parameter for a broken file, so the figure is a plain
                         count and the queue below names the rows. --}}
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['kpiRepair']) }}</dt>
                        <dd class="dash-kpi mt-4">{{ $rusakCount }}</dd>
                        <dd class="dash-body mt-3 text-ink-70">
                            {{ $tanpaAltCount }} {{ tval($copy['repairAltCount']) }}
                        </dd>
                    </div>

                    {{-- The storage size: the one formatter, over the same rows
                         the repair queue and the folder bars read. --}}
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['kpiStorage']) }}</dt>
                        <dd class="dash-kpi mt-4">{{ $ukuranTotal }}</dd>
                    </div>

                    {{-- The content waiting for the Owner's decision. The figure
                         opens the content register. --}}
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['kpiPending']) }}</dt>
                        <dd class="dash-kpi mt-4">
                            <a href="{{ route('admin.content.index') }}"
                               class="relative underline decoration-1 underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $kontenMenungguCount }}
                                <span class="sr-only">— {{ tval($copy['kpiPending']) }}</span>
                            </a>
                        </dd>
                    </div>
                </dl>

                {{-- The accounts card: the active accounts per role, the three
                     kinds the Web Manager administers. A revoked account is not
                     counted — the card names the accounts that may work today. --}}
                <div class="mt-16 border-t border-hairline pt-8">
                    <h3 class="dash-eyebrow">{{ tval($copy['accountsHeading']) }}</h3>

                    <dl class="mt-8 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-3">
                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['accountsClient']) }}</dt>
                            <dd class="dash-kpi mt-3">{{ $clientCount }}</dd>
                        </div>

                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['accountsStaff']) }}</dt>
                            <dd class="dash-kpi mt-3">{{ $staffCount }}</dd>
                        </div>

                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['accountsManager']) }}</dt>
                            <dd class="dash-kpi mt-3">{{ $managerCount }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- 2 · THE BACKUP BAND — the last run's facts, the failure count, and
                 the last fourteen runs as small marks. The history is the
                 `backup` audit rows. --}}
            <section class="dash-section border-t border-hairline" id="backup" aria-labelledby="backup-label">
                <h2 id="backup-label" class="dash-eyebrow">{{ tval($copy['backupHeading']) }}</h2>

                @if ($backupTerakhir === null)
                    <p class="dash-body mt-8 text-ink-70">{{ tval($copy['backupEmpty']) }}</p>
                @else
                    <dl class="mt-10 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['backupLast']) }}</dt>
                            <dd class="mt-4 text-[20px] leading-none tabular-nums">
                                {{ $backupTerakhir->timestamp->format('d/m/Y H:i') }}
                            </dd>
                        </div>

                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['backupSize']) }}</dt>
                            <dd class="mt-4 text-[20px] leading-none tabular-nums">
                                {{ isset($backupTerakhir->after_value['ukuran'])
                                    ? \App\Models\Media::formatUkuran((int) $backupTerakhir->after_value['ukuran'])
                                    : '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['backupStatus']) }}</dt>
                            <dd class="mt-4">
                                {{-- The chip always carries its text: colour is
                                     never the only signal. --}}
                                @if (($backupTerakhir->after_value['status'] ?? null) === 'berhasil')
                                    <span class="border border-hairline px-2 py-1 text-[13px] text-forest">{{ tval($copy['backupSucceeded']) }}</span>
                                @elseif (($backupTerakhir->after_value['status'] ?? null) === 'gagal')
                                    <span class="border border-hairline px-2 py-1 text-[13px] text-rust">{{ tval($copy['backupFailed']) }}</span>
                                @else
                                    <span class="border border-hairline px-2 py-1 text-[13px]">{{ tval($copy['backupUnknown']) }}</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="dash-eyebrow">{{ tval($copy['backupFailedCount']) }}</dt>
                            <dd class="dash-kpi mt-4">{{ $backupGagalCount }}</dd>
                        </div>
                    </dl>

                    {{-- The run strip: one small mark per run, oldest to
                         newest, rust for a failure. The marks are decoration —
                         the run count, the failure count and the table below
                         carry the same facts as text. --}}
                    @if ($backupRuns->isNotEmpty())
                        @php
                            $stripFailed = $backupRuns
                                ->filter(fn ($run): bool => ($run->after_value['status'] ?? null) === 'gagal')
                                ->count();
                        @endphp

                        <div class="mt-16 border-t border-hairline pt-8">
                            <h3 class="dash-eyebrow">{{ tval($copy['backupStripHeading']) }}</h3>

                            <div role="img"
                                 aria-label="{{ tval($copy['backupStripLabel']) }}: {{ $backupRuns->count() }} {{ tval($copy['runHeading']) }}, {{ $stripFailed }} {{ tval($copy['backupStripFailures']) }}"
                                 class="mt-6 flex h-10 items-center gap-1">
                                @foreach ($backupRuns as $run)
                                    @php
                                        $runStatus = $run->after_value['status'] ?? null;
                                        $runColor = match ($runStatus) {
                                            'gagal' => 'var(--color-rust)',
                                            'berhasil' => 'var(--color-ink)',
                                            default => 'var(--color-hairline)',
                                        };
                                    @endphp

                                    <span aria-hidden="true" class="block h-6 w-full" style="background: {{ $runColor }}"></span>
                                @endforeach
                            </div>

                            <p class="dash-body mt-4 text-ink-70">
                                {{ $backupRuns->count() }} {{ tval($copy['runHeading']) }} ·
                                {{ $stripFailed }} {{ tval($copy['backupStripFailures']) }}
                            </p>

                            <details class="mt-4 text-ink-70">
                                <summary class="inline-flex min-h-[44px] cursor-pointer items-center text-[13px] uppercase tracking-[0.14em]">
                                    {{ tval($copy['backupStripDetails']) }}
                                </summary>

                                <table class="mt-2 w-full border-collapse text-left text-sm tabular-nums">
                                    <caption class="sr-only">{{ tval($copy['backupStripLabel']) }}</caption>
                                    <thead>
                                        <tr class="border-b border-hairline text-[13px] uppercase tracking-[0.14em] text-ink-70">
                                            <th scope="col" class="py-2 pr-4 text-left font-normal">{{ tval($copy['backupLast']) }}</th>
                                            <th scope="col" class="py-2 text-left font-normal">{{ tval($copy['backupStatus']) }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($backupRuns as $run)
                                            <tr class="border-t border-hairline">
                                                <th scope="row" class="py-2 pr-4 text-left font-normal text-ink-70">{{ $run->timestamp->format('d/m/Y H:i') }}</th>
                                                <td class="py-2">
                                                    @if (($run->after_value['status'] ?? null) === 'gagal')
                                                        <span class="text-rust">{{ tval($copy['backupFailed']) }}</span>
                                                    @elseif (($run->after_value['status'] ?? null) === 'berhasil')
                                                        <span>{{ tval($copy['backupSucceeded']) }}</span>
                                                    @else
                                                        <span class="text-ink-70">{{ tval($copy['backupUnknown']) }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </details>
                        </div>
                    @else
                        <p class="dash-body mt-10 text-ink-70">{{ tval($copy['backupStripEmpty']) }}</p>
                    @endif

                    {{-- The failed run: the specification's error state
                         (concept/pages/web-manager.md:214-216). It appears when
                         the **latest** run failed — a later success clears it.
                         The `--rust` label carries its text; colour is never the
                         only signal. --}}
                    @if (($backupTerakhir->after_value['status'] ?? null) === 'gagal')
                        <div class="mt-16 border-t border-hairline pt-8">
                            <p class="block text-[13px] uppercase tracking-[0.14em] text-rust">{{ tval($copy['backupAttention']) }}</p>
                            <p class="dash-body mt-3 tabular-nums">
                                {{ $backupTerakhir->timestamp->format('d/m/Y H:i') }}
                                — {{ $backupTerakhir->after_value['alasan'] ?? '—' }}
                            </p>

                            <p class="mt-6">
                                <a href="{{ route('admin.maintenance.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ tval($copy['backupSeeHistory']) }}
                                </a>
                            </p>
                        </div>
                    @endif
                @endif
            </section>

            {{-- 3 · THE REPAIR QUEUE — the page's largest object: a real table of
                 the rows a person has to act on, built from the broken-media
                 rows the controller already reads. The counts are plain: the
                 media index has no query parameter for a broken file or a
                 missing alt, so a link there would land on an unfiltered list. --}}
            <section class="dash-section border-t border-hairline" id="perbaikan" aria-labelledby="perbaikan-label">
                <h2 id="perbaikan-label" class="dash-eyebrow">{{ tval($copy['repairHeading']) }}</h2>

                <p class="dash-body mt-6 text-ink-70">{{ tval($copy['repairNote']) }}</p>

                <dl class="mt-10 grid grid-cols-1 gap-x-10 gap-y-10 sm:grid-cols-2">
                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['repairBrokenCount']) }}</dt>
                        <dd class="dash-kpi mt-4">{{ $rusakCount }}</dd>
                    </div>

                    <div class="border-t border-hairline pt-5">
                        <dt class="dash-eyebrow">{{ tval($copy['repairAltCount']) }}</dt>
                        <dd class="dash-kpi mt-4">{{ $tanpaAltCount }}</dd>
                    </div>
                </dl>

                @if ($repairRows->isEmpty())
                    <p class="dash-body mt-12 text-ink-70">{{ tval($copy['repairEmpty']) }}</p>
                @else
                    @php
                        $problemKeys = [
                            'berkas' => 'problemBroken',
                            'alt' => 'problemAlt',
                        ];
                    @endphp

                    <div class="mt-12 overflow-x-auto">
                        <div class="overflow-x-auto min-w-0">
                        <table class="w-full border-collapse text-left" aria-label="{{ tval($copy['repairHeading']) }}">
                            <thead>
                                <tr class="border-b border-hairline">
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colProblem']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colFile']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colFolder']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colSize']) }}</th>
                                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colDate']) }}</th>
                                    <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colAction']) }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($repairRows as $row)
                                    @php $mediaRow = $row['media']; @endphp

                                    <tr class="border-b border-hairline">
                                        <td class="py-5 pr-4">
                                            {{-- The chip always carries its text: colour is
                                                 never the only signal. --}}
                                            <span class="flex flex-wrap gap-2">
                                                @foreach ($row['masalah'] as $masalah)
                                                    <span @class([
                                                        'border border-hairline px-2 py-1 text-[13px]',
                                                        'text-rust' => $masalah === 'berkas',
                                                        'text-ink' => $masalah !== 'berkas',
                                                    ])>{{ tval($copy[$problemKeys[$masalah]]) }}</span>
                                                @endforeach
                                            </span>
                                        </td>
                                        <td class="py-5 pr-4 text-[15px]">{{ $mediaRow->nama }}</td>
                                        <td class="py-5 pr-4 text-[15px] text-ink-70">{{ tval($mediaRow->folder->label()) }}</td>
                                        <td class="py-5 pr-4 text-[15px] tabular-nums text-ink-70">{{ $mediaRow->ukuranTeks() }}</td>
                                        <td class="py-5 pr-4 text-[15px] tabular-nums text-ink-70">{{ $mediaRow->created_at?->format('d/m/Y') }}</td>
                                        <td class="py-5">
                                            <a href="{{ route('admin.media.show', $mediaRow) }}"
                                               class="relative inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                                {{ tval($copy['actionOpen']) }}
                                                <span class="sr-only">— {{ $mediaRow->nama }}</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <p class="dash-body mt-8 text-ink-70">
                        @if ($repairRows->count() >= $repairLimit)
                            {{ $repairLimit }} {{ tval($copy['repairTruncated']) }} ·
                        @endif

                        <a href="{{ route('admin.media.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ tval($copy['repairSeeAll']) }}
                        </a>
                    </p>
                @endif
            </section>

            {{-- 4 · STORAGE BY FOLDER — the same rows again, folded per folder.
                 The bars carry whole megabytes (`format="raw"`), so the unit is
                 stated in the note and the exact total is printed beside the
                 chart; the bar lengths themselves are computed from the bytes,
                 so rounding never distorts the comparison. --}}
            <section class="dash-section border-t border-hairline" id="penyimpanan" aria-labelledby="penyimpanan-label">
                <h2 id="penyimpanan-label" class="dash-eyebrow">{{ tval($copy['storageHeading']) }}</h2>

                @if ($mediaCount === 0)
                    <p class="dash-body mt-8 text-ink-70">{{ tval($copy['storageEmpty']) }}</p>
                @else
                    @php
                        $maxBytes = max(array_map(fn (array $row): int => (int) $row['bytes'], $folderRows) ?: [0]);

                        $folderChartRows = array_map(fn (array $row): array => [
                            'label' => tval($row['label']),
                            'value' => $row['value'],
                            'percent' => $maxBytes > 0 ? ($row['bytes'] / $maxBytes * 100) : null,
                        ], $folderRows);
                    @endphp

                    <div class="mt-10">
                        <x-chart.bars
                            :rows="$folderChartRows"
                            format="raw"
                            :label="tval($copy['storageChartLabel'])" />
                    </div>

                    <p class="dash-body mt-6 text-ink-70">{{ tval($copy['storageNote']) }}</p>

                    <p class="dash-body mt-6">
                        <span class="dash-eyebrow">{{ tval($copy['storageTotal']) }}</span>
                        <span class="tabular-nums">{{ $ukuranTotal }}</span>
                    </p>
                @endif
            </section>
        </main>
    </body>
</html>
