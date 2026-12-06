<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Event list' : 'Daftar Event' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Event list' : 'Daftar Event' }}</h1>
                </div>

                @if ($canWrite)
                    {{-- The create action arrives with the route that serves it:
                         the button is the register's one entry to the write
                         path. --}}
                    <a href="{{ route('events.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Add event' : 'Tambah Event' }}
                    </a>
                @endif
            </header>

            @include('partials.crumbs', [
                'items' => [
                    [
                        'label' => ['id' => 'Beranda', 'en' => 'Home'],
                        // The link follows the dashboard's gate: only Staff and
                        // Manager may open it (Owner's read-only register has
                        // its own home, and the crawl asserts every rendered
                        // link answers <400).
                        'route' => in_array(auth()->user()?->role()->value, ['staff', 'manager'], true) ? 'dashboard' : null,
                    ],
                    ['label' => ['id' => 'Event', 'en' => 'Events']],
                ],
            ])

            {{-- The whole register is one GET form: the search and the filter
                 are the list's state, so they live in the URL and survive a
                 page change as well as a reload. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-64 flex-1">
                    <label for="q" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Search' : 'Cari' }}</label>
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="min-w-56">
                    <label for="status" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event status' : 'Status' }}</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages: the house
                             pairs every Indonesian term with its English
                             counterpart. --}}
                        <option value="">Semua status / All statuses</option>
                        @foreach (\App\Enums\EventStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    {{-- Back to the unfiltered register: the event list is the
                         only route this screen may link to. --}}
                    <a href="{{ route('events.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Reset
                    </a>
                </div>
            </form>

            @if ($events->isEmpty())
                @if ($events->currentPage() > $events->lastPage() && $events->total() > 0)
                    {{-- Laravel does not clamp `?page=`: a page past the last
                         yields an empty page although the register still holds
                         events. Saying "no events" there would be a lie, so
                         the screen names the real condition. --}}
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                        <p class="mt-4">
                            <a href="{{ $events->url($events->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Halaman terakhir / Last page
                            </a>
                        </p>
                    </div>
                @elseif ($search === '' && $status === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No events yet.' : 'Belum ada event.' }}</p>

                        @if ($canWrite)
                            {{-- The empty register offers the action that fills
                                 it, now that the create route exists. --}}
                            <p class="mt-4">
                                <a href="{{ route('events.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Add event' : 'Tambah Event' }}
                                </a>
                            </p>
                        @endif
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No events match your search.' : 'Tidak ada event yang cocok.' }}</p>
                        <p class="mt-4">
                            <a href="{{ route('events.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Reset
                            </a>
                        </p>
                    </div>
                @endif
            @else
                @php
                    $eventHead = [
                        ['label' => 'ID', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Name' : 'Nama'],
                        ['label' => $locale === 'en' ? 'Date' : 'Tanggal', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Location' : 'Lokasi'],
                        ['label' => 'Status'],
                        ['label' => $locale === 'en' ? 'Action' : 'Aksi'],
                    ];

                    $eventRows = $events->map(function ($event) use ($monthLabels, $canWrite, $locale) {
                        return [
                            ['figure' => $event->id],
                            $event->nama_event,
                            ['figure' => $event->tanggal_event->day.' '.$monthLabels[$event->tanggal_event->format('m')].' '.$event->tanggal_event->year],
                            $event->lokasi,
                            // The chip always carries its text: colour is never
                            // the only signal.
                            ['html' => '<span class="border border-hairline px-2 py-1 '.e($event->status_event->tone() ?? '').'">'.e(tval($event->status_event->label())).'</span>'],
                            // Every row repeats the same link text, so each
                            // action names its own event for a screen reader
                            // (WCAG 2.4.4); the visible label is unchanged.
                            ['html' => '<div class="relative flex flex-wrap items-center gap-2">'
                                . '<a href="'.e(route('events.show', $event)).'" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-2 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'View' : 'Lihat').'<span class="sr-only"> — '.e($event->nama_event).'</span></a>'
                                . ($canWrite
                                    ? '<a href="'.e(route('events.edit', $event)).'" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-2 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'Edit' : 'Edit').'<span class="sr-only"> — '.e($event->nama_event).'</span></a>'
                                        . '<a href="'.e(route('events.delete', $event)).'" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-2 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'Delete' : 'Hapus').'<span class="sr-only"> — '.e($event->nama_event).'</span></a>'
                                    : '')
                                . '</div>'],
                        ];
                    })->all();
                @endphp

                <x-table :head="$eventHead" :rows="$eventRows" class="mt-8" :aria-label="$locale === 'en' ? 'Event list' : 'Daftar event'" />

                <x-pagination :paginator="$events" />
            @endif
        </main>
    </body>
</html>
