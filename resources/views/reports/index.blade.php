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
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Reports' : 'Laporan' }}</h1>
                </div>

            {{-- The export controls of this report: the print view and the CSV
                 file, each carrying the current filters. There are none when
                 the table is open and empty: the report itself is the
                 screen, not the export. --}}
            @unless ($noReport)
                <div class="flex flex-wrap items-center gap-2">
                    @include('reports.partials.export-controls')
                </div>
            @endunless
            </header>

            {{-- The tab list is the screen's navigation: it carries only the
                 reports this account may read, because a report the account
                 may not read is not a tab
                 (concept/pages/reports.md:50-51). --}}
            <nav class="mt-8 flex flex-wrap items-center gap-4 border-b border-hairline pb-4" aria-label="Jenis laporan / Report type">
                @foreach ($tabs as $tab)
                    @if ($tab['key'] === $report)
                        {{-- The current report is text, not a link: the absence
                             of the action is the signal, and `aria-pressed`
                             names it for assistive technology. A tab selects a
                             report in place, so it is not a page. --}}
                        <span aria-pressed="true" class="border-b border-ink pb-1 text-[13px] uppercase tracking-[0.14em]">{{ tval($tab['title']) }}</span>
                    @else
                        <a href="{{ route('reports.index', ['report' => $tab['key']]) }}" aria-pressed="false" class="inline-flex min-h-[44px] items-center pb-1 text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ tval($tab['title']) }}</a>
                    @endif
                @endforeach
            </nav>

            @if ($noReport)
                {{-- The account has the Laporan toggle, but no module's read
                     opens any report: the door is open and the table isn't,
                     and the screen names that state rather than a 403, which
                     is what the door's purpose would evade. --}}
                <section class="mt-8 border-b border-hairline pb-6">
                    <h2 class="text-2xl font-medium">{{ tval($title) }}</h2>
                </section>
            @else
                <h2 class="mt-8 text-xl font-medium">{{ tval($title) }}</h2>

                {{-- The whole report is one GET form: the filters are the
                     report's state, so they live in the URL and survive a page
                     change as well as a reload. The report travels as a hidden
                     field, because the form's action carries the path alone. --}}
                <form
                    method="GET"
                    action="{{ route('reports.index') }}"
                    class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6"
                    data-fragment-form
                    data-fragment-target="#{{ $report }}-results"
                >
                    <input type="hidden" name="report" value="{{ $report }}">

                    @include('reports.partials.'.$report.'-filter-fields')

                    <div class="flex items-end gap-4">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                        </button>

                        {{-- Back to the unfiltered report: this screen's own route
                             is the only one it may link to. --}}
                        <a href="{{ route('reports.index', ['report' => $report]) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            Reset
                        </a>
                    </div>
                </form>

                <div id="{{ $report }}-results">
                    @include('reports.'.$report)
                </div>
            @endif
        </main>
    </body>
</html>
