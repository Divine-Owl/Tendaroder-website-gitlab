<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Event detail' : 'Detail Event' }} — {{ config('app.name') }}</title>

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
                    {{-- The event's name is data, not a label, so the bilingual
                         pair here is the screen's own name; the event is named
                         in the information block below. --}}
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Event detail' : 'Detail Event' }}</h1>
                </div>

                @if ($canWrite)
                    <a href="{{ route('events.edit', $event) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Edit
                    </a>
                @endif
            </header>

            {{-- The event's full information. The description spans both
                 columns; every other fact is a label pair with its value. --}}
            <dl class="mt-8 grid gap-x-8 gap-y-6 border-b border-hairline pb-8 sm:grid-cols-2">
                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event ID' : 'ID Event' }}</span>
                    </dt>
                    <dd class="mt-2 text-base tabular-nums">{{ $event->id }}</dd>
                </div>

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

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event status' : 'Status' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">
                        {{-- The chip always carries its text: colour is never
                             the only signal, and the colours are the same two
                             the register uses. --}}
                        <span @class([
                            'border border-hairline px-2 py-1',
                            $event->status_event->tone(),
                        ])>{{ tval($event->status_event->label()) }}</span>
                    </dd>
                </div>

                <div>
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Linked client' : 'Pelanggan terkait' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $clientName ?? '—' }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt>
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Description' : 'Deskripsi' }}</span>
                    </dt>
                    <dd class="mt-2 text-base">{{ $event->deskripsi ?: '—' }}</dd>
                </div>
            </dl>

            {{-- The tabs are links carrying the `tab` parameter: the app has no
                 JavaScript framework, so the server renders the active
                 section. The active tab carries `aria-current` and a visible
                 marker, so it is never colour alone. --}}
            <nav class="mt-8 flex flex-wrap gap-2 border-b border-hairline" aria-label="Tab detail event / Event detail tabs">
                @foreach ([
                    ['kebutuhan', 'Kebutuhan', 'Needs'],
                    ['vendor', 'Vendor', 'Vendors'],
                    ['anggaran', 'Anggaran', 'Budget'],
                ] as [$tabKey, $tabLabel, $tabEnglish])
                    {{-- A tab the account may not read is not offered: the server refuses it
                         anyway, and a link to a 403 is not a screen. --}}
                    @continue($tabKey === 'anggaran' && ! $canReadBudget)
                    @php
                        $isActive = $tab === $tabKey;
                    @endphp
                    <a
                        href="{{ route('events.show', ['event' => $event->id, 'tab' => $tabKey]) }}"
                        data-fragment-link
                        data-fragment-target="#event-tabs"
                        @if ($isActive) aria-current="page" @endif
                        @class([
                            'border-b-2 px-3 py-2',
                            'border-ink' => $isActive,
                            'border-hairline' => ! $isActive,
                        ])
                    >
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? $tabEnglish : $tabLabel }}</span>
                        @if ($isActive)
                            <span class="mt-1 block text-[11px] uppercase tracking-[0.14em]">Aktif / Active</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div id="event-tabs">
                @include('event._tabs')
            </div>

            {{-- The status history: the event's own `ubah` rows read back,
                 filtered to the ones where the status actually moved. --}}
            <section class="mt-12 border-t border-hairline pt-6">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status history' : 'Riwayat status' }}</h2>

                @if ($history->isEmpty())
                    <div class="mt-6">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No status change yet.' : 'Belum ada perubahan status.' }}</p>
                    </div>
                @else
                    <ul class="mt-6">
                        @foreach ($history as $entry)
                            @php
                                // The filter in the controller guarantees both
                                // keys exist; the fallback only keeps the view
                                // renderable if a row ever slips through.
                                $from = $entry->before_value['status_event'] ?? '—';
                                $to = $entry->after_value['status_event'] ?? '—';
                            @endphp
                            <li class="border-b border-hairline py-3">
                                <p class="text-[13px]">{{ $from }} → {{ $to }}</p>
                                <p class="mt-1 text-[13px]">
                                    {{ $actorNames[$entry->actor_id] ?? '—' }}
                                    · {{ $entry->timestamp->day }} {{ $monthLabels[$entry->timestamp->format('m')] }} {{ $entry->timestamp->year }} {{ $entry->timestamp->format('H:i') }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <p class="mt-8 text-base text-ink-70">
                <a href="{{ route('events.index') }}" class="underline">{{ $locale === 'en' ? 'Back to the list' : 'Kembali ke daftar' }}</a>
            </p>
        </main>
    </body>
</html>
