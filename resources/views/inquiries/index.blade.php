<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Inquiry list' : 'Daftar Permintaan' }} — {{ config('app.name') }}</title>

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
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Inquiry list' : 'Daftar Permintaan' }}</h1>
                    <p class="mt-1 text-base text-ink-70">Order queue</p>
                </div>

                @if ($pendingCount > 0)
                    <span class="border border-hairline px-3 py-1 text-[13px] uppercase tracking-[0.14em]">
                        {{ $pendingCount }} {{ tval($copy['waiting']) }}
                    </span>
                @endif
            </header>

            {{-- The whole register is one GET form: the search and the filters
                 are the list's state, so they live in the URL and survive a
                 page change as well as a reload. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-64 flex-1">
                    <label for="q" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['search']) }}</label>
                    <p class="mt-1 text-base text-ink-70">Search</p>
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="min-w-48">
                    <label for="status" class="block text-[13px] uppercase tracking-[0.14em]">Status</label>
                    <p class="mt-1 text-base text-ink-70">Order status</p>
                    <select
                        id="status"
                        name="status"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">Semua status / All statuses</option>
                        @foreach (\App\Enums\OrderStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-48">
                    <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['kind']) }}</label>
                    <p class="mt-1 text-base text-ink-70">Kind</p>
                    <select
                        id="jenis"
                        name="jenis"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">Semua jenis / All kinds</option>
                        @foreach (\App\Enums\OrderKind::cases() as $option)
                            <option value="{{ $option->value }}" @selected($jenis === $option)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['apply']) }}</span>
                        <span class="mt-1 block text-base text-ink-70">Apply</span>
                    </button>

                    <a href="{{ route('inquiries.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Reset
                    </a>
                </div>
            </form>

            @if ($orders->isEmpty())
                @if ($orders->currentPage() > $orders->lastPage() && $orders->total() > 0)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ tval($copy['pageMissing']) }}</p>
                        <p class="mt-1 text-base text-ink-70">This page does not exist.</p>
                        <p class="mt-4">
                            <a href="{{ $orders->url($orders->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Halaman terakhir / Last page
                            </a>
                        </p>
                    </div>
                @elseif ($search === '' && $status === null && $jenis === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ tval($copy['emptyQueue']) }}</p>
                        <p class="mt-1 text-base text-ink-70">No inquiries yet.</p>
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ tval($copy['emptySearch']) }}</p>
                        <p class="mt-1 text-base text-ink-70">No inquiries match your search.</p>
                        <p class="mt-4">
                            <a href="{{ route('inquiries.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Reset
                            </a>
                        </p>
                    </div>
                @endif
            @else
                <div class="overflow-x-auto">
                <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Inquiry list' : 'Daftar pengajuan' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">ID</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name / type' : 'Nama / Jenis' }}</th>
                            <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Client</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event date' : 'Tanggal Acara' }}</th>
                            <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Submitted date' : 'Tanggal Diajukan' }}</th>
                            <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</th>
                            <th scope="col" class="py-3 pl-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actions' : 'Aksi' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">#{{ $order->id }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($order->jenis->value === 'pemesanan')
                                        {{ $order->jenis_acara ? tval($order->jenis_acara->label()) : '—' }}
                                    @else
                                        {{ $order->topik }}
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-[13px]">
                                    {{ $order->client->nama }}
                                    @if ($order->client->telepon)
                                        <br><span class="text-ink-70">{{ $order->client->telepon }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                                    @if ($order->tanggal_acara)
                                        {{ $order->tanggal_acara->day }} {{ $monthLabels[$order->tanggal_acara->format('m')] }} {{ $order->tanggal_acara->year }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                                    {{ $order->created_at->day }} {{ $monthLabels[$order->created_at->format('m')] }} {{ $order->created_at->year }}
                                </td>
                                <td class="py-3 text-[13px]">
                                    <span @class([
                                        'border border-hairline px-2 py-1',
                                        $order->status->tone(),
                                    ])>{{ tval($order->status->label()) }}</span>
                                </td>
                                <td class="relative py-3 pl-4 text-[13px]">
                                    <a href="{{ route('inquiries.show', $order) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ $locale === 'en' ? 'View' : 'Lihat' }}<span class="sr-only"> — #{{ $order->id }}</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>

                @if ($orders->hasPages())
                    <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                        @if ($orders->onFirstPage())
                            <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['previous']) }}</span>
                        @else
                            <a href="{{ $orders->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ tval($copy['previous']) }}
                            </a>
                        @endif

                        @php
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
                        {{ tval($copy['pageWord']) }} {{ $orders->currentPage() }} {{ tval($copy['ofWord']) }} {{ $orders->lastPage() }}
                    </p>
                    <p class="mt-1 text-base text-ink-70">
                        Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}
                    </p>
                @endif
            @endif
        </main>
    </body>
</html>
