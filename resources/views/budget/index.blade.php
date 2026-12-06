<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Budget list' : 'Daftar Anggaran' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Budget list' : 'Daftar Anggaran' }}</h1>
                </div>

                @if ($canWrite)
                    {{-- The create action arrives with the route that serves it:
                         the button is the register's one entry to the write
                         path. --}}
                    <a href="{{ route('budgets.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Add budget' : 'Tambah Anggaran' }}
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
                    ['label' => ['id' => 'Budgeting', 'en' => 'Budgeting']],
                ],
            ])

            {{-- The whole register is one GET form: the search and the filter
                 are the register's state, so they live in the URL and survive
                 a page change as well as a reload. --}}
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
                    <label for="event" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event filter' : 'Event' }}</label>
                    <select
                        id="event"
                        name="event"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages: the house
                             pairs every Indonesian term with its English
                             counterpart. --}}
                        <option value="">Semua event / All events</option>
                        @foreach ($events as $event)
                            <option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->nama_event }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    {{-- Back to the unfiltered register: the budget list is the
                         only route this screen may link to. --}}
                    <a href="{{ route('budgets.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Reset
                    </a>
                </div>
            </form>

            {{-- The header summary: the four figures of the whole filtered
                 set, not of the page. A summary that moved between page 1 and
                 page 2 would be worse than none. --}}
            <section class="mt-8 border-b border-hairline pb-6">
                <dl class="grid gap-y-6 sm:grid-cols-4">
                    <x-card class="sm:pr-6" :figure="$rupiah($summary->anggaran)" :label-id="$locale === 'en' ? 'Total budget' : 'Total anggaran'" />
                    <x-card class="sm:border-l sm:border-hairline sm:px-6" :figure="$rupiah($summary->realisasi)" :label-id="$locale === 'en' ? 'Total realisation' : 'Total realisasi'" />
                    <x-card class="sm:border-l sm:border-hairline sm:px-6" :figure="$rupiah($summary->sisa())" :label-id="$locale === 'en' ? 'Remaining' : 'Sisa'" />
                    <x-card class="sm:border-l sm:border-hairline sm:pl-6" :figure="$percent($summary->usagePercentTenths())" :label-id="$locale === 'en' ? 'Percentage' : 'Persentase'">
                        <div class="mt-4">
                            {{-- The chip always carries its text: colour is
                                 never the only signal. --}}
                            <span @class([
                                'border border-hairline px-2 py-1',
                                $summary->statusBatas()->tone(),
                            ])>{{ tval($summary->statusBatas()->label()) }}</span>
                        </div>
                    </x-card>
                </dl>

                @if ($hasRejected)
                    {{-- A refused line stays visible, but its money is outside
                         the plan. The summary says so, so the smaller total is
                         never read as an error. --}}
                    <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'Rejected budgets are excluded from these totals.' : 'Anggaran yang ditolak tidak dihitung dalam total.' }}</p>
                @endif
            </section>

            @if ($budgets->isEmpty())
                @if ($budgets->currentPage() > $budgets->lastPage() && $budgets->total() > 0)
                    {{-- Laravel does not clamp `?page=`: a page past the last
                         yields an empty page although the register still holds
                         budgets. Saying "no budgets" there would be a lie, so
                         the screen names the real condition. --}}
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                        <p class="mt-4">
                            <a href="{{ $budgets->url($budgets->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Halaman terakhir / Last page
                            </a>
                        </p>
                    </div>
                @elseif ($search === '' && $eventId === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No budgets yet.' : 'Belum ada anggaran.' }}</p>

                        @if ($canWrite)
                            {{-- The empty register offers the action that fills
                                 it, now that the create route exists. --}}
                            <p class="mt-4">
                                <a href="{{ route('budgets.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Add budget' : 'Tambah Anggaran' }}
                                </a>
                            </p>
                        @endif
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No budgets match your filter.' : 'Tidak ada anggaran yang cocok.' }}</p>
                        <p class="mt-4">
                            <a href="{{ route('budgets.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Reset
                            </a>
                        </p>
                    </div>
                @endif
            @else
                @php
                    $budgetHead = [
                        ['label' => 'Event'],
                        ['label' => $locale === 'en' ? 'Budget name' : 'Nama Anggaran'],
                        ['label' => $locale === 'en' ? 'Category' : 'Kategori'],
                        ['label' => $locale === 'en' ? 'Budget' : 'Anggaran', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Actual' : 'Realisasi', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Remaining' : 'Sisa', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Budget status' : 'Status Anggaran'],
                        ['label' => $locale === 'en' ? 'Action' : 'Aksi'],
                    ];

                    $budgetRows = $budgets->map(function ($budget) use ($lineSummary, $rupiah, $canWrite, $canApprove, $locale) {
                        $line = $lineSummary($budget);
                        $isPending = $budget->status_budget->value === 'Menunggu Persetujuan';

                        return [
                            $budget->event->nama_event,
                            $budget->nama_anggaran,
                            $budget->kategori_biaya,
                            ['figure' => $rupiah($budget->anggaran)],
                            ['figure' => $rupiah($line->realisasi)],
                            // A negative remaining shows its minus sign: the
                            // overspend is never hidden.
                            ['figure' => $rupiah($line->sisa())],
                            // Two statuses, two chips: the approval and the
                            // limit. Each carries its text, so colour is never
                            // the only signal.
                            ['html' => '<div class="flex flex-wrap items-center gap-2">'
                                . '<span class="border border-hairline px-2 py-1 '.e($budget->status_budget->tone() ?? '').'">'.e(tval($budget->status_budget->label())).'</span>'
                                . '<span class="border border-hairline px-2 py-1 '.e($line->statusBatas()->tone()).'">'.e(tval($line->statusBatas()->label())).'</span>'
                                . '</div>'],
                            // Every row repeats the same action text, so each
                            // control names its own budget line (WCAG 2.4.4).
                            ['html' => '<div class="relative flex flex-wrap items-center gap-2">'
                                . '<a href="'.e(route('events.show', ['event' => $budget->event_id, 'tab' => 'anggaran'])).'" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'View' : 'Lihat').'<span class="sr-only"> — '.e($budget->nama_anggaran).'</span></a>'
                                . ($canApprove && $isPending
                                    ? '<form method="POST" action="'.e(route('manager.budgets.approve', $budget)).'">'
                                        . '<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                                        . '<button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'Approve' : 'Setujui').'<span class="sr-only"> — '.e($budget->nama_anggaran).'</span></button>'
                                        . '</form>'
                                    : '')
                                . ($canWrite
                                    ? '<a href="'.e(route('budgets.edit', $budget)).'" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'Edit' : 'Ubah').'<span class="sr-only"> — '.e($budget->nama_anggaran).'</span></a>'
                                        . '<form method="POST" action="'.e(route('budgets.destroy', $budget)).'">'
                                        . '<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                                        . '<button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">'.e($locale === 'en' ? 'Delete' : 'Hapus').'<span class="sr-only"> — '.e($budget->nama_anggaran).'</span></button>'
                                        . '</form>'
                                    : '')
                                . '</div>'],
                        ];
                    })->all();
                @endphp

                <x-table :head="$budgetHead" :rows="$budgetRows" class="mt-8" :aria-label="$locale === 'en' ? 'Budget list' : 'Daftar anggaran'" />

                <x-pagination :paginator="$budgets" />
            @endif
        </main>
    </body>
</html>
