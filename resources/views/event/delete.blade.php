<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $heading }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? $headingEnglish : $heading }}</h1>

                {{-- The event's identity is context only: the screen names what
                     it deletes, never a field of it. --}}
                <p class="mt-1 text-base text-ink-70">Event #{{ $event->id }}</p>
            </header>

            <dl class="mt-8 grid gap-x-8 gap-y-6 border-b border-hairline pb-8 sm:grid-cols-2">
                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event name' : 'Nama event' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $event->nama_event }}</dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Date' : 'Tanggal' }}</span>
                    </dt>
                    <dd class="mt-2 text-base tabular-nums">
                        {{ $event->tanggal_event->day }} {{ $monthLabels[$event->tanggal_event->format('m')] }} {{ $event->tanggal_event->year }}
                    </dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Location' : 'Lokasi' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $event->lokasi }}</dd>
                </div>
            </dl>

            <div class="mt-8 border-b border-hairline pb-8">
                <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Consequence' : 'Konsekuensi' }}</p>

                {{-- The event is deactivated, never destroyed: the row and the
                     audit trail survive, so the copy never claims permanence. --}}
                <p class="mt-4 text-base">{{ $locale === 'en' ? 'This event will be deactivated.' : 'Event ini akan dinonaktifkan.' }}</p>

                <p class="mt-4 text-base">{{ $locale === 'en' ? $needsCount.' related needs will be deactivated with it.' : $needsCount.' kebutuhan terkait juga akan dinonaktifkan.' }}</p>

                <p class="mt-4 text-base">{{ $locale === 'en' ? $eventVendorsCount.' related vendor links will be deactivated with it.' : $eventVendorsCount.' relasi vendor terkait juga akan dinonaktifkan.' }}</p>

                {{-- The budget half of the delete's reach: the lines and the expenses beneath
                     them, counted separately because they are two kinds of row. --}}
                <p class="mt-4 text-base">{{ $locale === 'en' ? $budgetsCount.' related budgets will be deactivated with it.' : $budgetsCount.' anggaran terkait juga akan dinonaktifkan.' }}</p>

                <p class="mt-4 text-base">{{ $locale === 'en' ? $expensesCount.' related expenditures will be deactivated with it.' : $expensesCount.' pengeluaran terkait juga akan dinonaktifkan.' }}</p>

                <p class="mt-4 text-base">{{ $locale === 'en' ? 'The audit trail is kept.' : 'Riwayat audit tetap disimpan.' }}</p>
            </div>

            <form method="POST" action="{{ route('events.destroy', $event) }}" class="mt-8">
                @csrf

                {{-- The destructive action reads as destructive: rust is the
                     palette's warning token, and the label carries its text. --}}
                <button type="submit" class="border border-rust px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-rust">
                    {{ $locale === 'en' ? $headingEnglish : $heading }}
                </button>
            </form>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('events.index') }}" class="underline">{{ $locale === 'en' ? 'Cancel' : 'Batal' }}</a>
            </p>
        </main>
    </body>
</html>
