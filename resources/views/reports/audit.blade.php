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
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                </div>

                {{-- The screen's way back: the Owner's reports are the only
                     other surface the Owner reaches from here, and the audit
                     log is not an operational report — it is the Owner's
                     alone (concept/pages/owner-audit.md:3). --}}
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('owner.reports.index') }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['back']) }}</span>
                    </a>
                </div>
            </header>

            {{-- The rule the screen embodies, in both languages: the log is
                 append-only, and the application layer offers no surface that
                 could change it. --}}
            <p class="mt-6 text-base">{{ tval($copy['append_only']) }}</p>

            {{-- The whole screen is one GET form: the filters are the log's
                 state, so they live in the URL and survive a page change as
                 well as a reload. --}}
            <form
                method="GET"
                action="{{ route('owner.audit.index') }}"
                class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6"
                data-fragment-form
                data-fragment-target="#audit-results"
            >
                @include('reports.partials.audit-filter-fields')

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['apply']) }}</span>
                    </button>

                    {{-- Back to the unfiltered log: this screen's own route is
                         the only one it may reset to. --}}
                    <a href="{{ route('owner.audit.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['reset']) }}
                    </a>
                </div>
            </form>

            <div id="audit-results">
                @include('reports.partials.audit-results')
            </div>
        </main>
    </body>
</html>
