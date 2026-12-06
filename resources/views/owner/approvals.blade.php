<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Approval center' : 'Pusat Persetujuan' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ $locale === 'en' ? 'Skip to content' : 'Lewati ke konten' }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="border-b border-hairline pb-6">
                {{-- The screen's name is the centre's, not the queue's: the
                     budget queue and the content queue join it beneath. --}}
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Approval center' : 'Pusat Persetujuan' }}</h1>
            </header>

            @if ($notice)
                {{-- The pair arrives from the controller, which read it from
                     the session notice's copy map: the view never holds the
                     wording and never compares a message string. --}}
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ tval($notice) }}</p>
                </div>
            @endif

            <section class="mt-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor cooperation' : 'Kerja sama vendor' }}</h2>

                @if ($queue->isEmpty())
                    @if ($queue->currentPage() > $queue->lastPage() && $queue->total() > 0)
                        {{-- Laravel does not clamp `?page=`: a page past the last
                             yields an empty page although the queue still holds
                             relations. Saying "nothing is pending" there would
                             be a lie, so the screen names the real condition. --}}
                        <div class="py-16">
                            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                            <p class="mt-4">
                                <a href="{{ $queue->url($queue->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Last page' : 'Halaman terakhir' }}
                                </a>
                            </p>
                        </div>
                    @else
                        <div class="py-16">
                            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No vendor cooperation is pending.' : 'Tidak ada kerja sama vendor yang menunggu.' }}</p>
                        </div>
                    @endif
                @else
                    @php
                        // The English companion of the refused reason, resolved
                        // from the stable rule keys the request remembered — the
                        // screen never compares the Indonesian message.
                        $english = \App\Http\Requests\Owner\StoreApprovalRejectionRequest::englishMessages(
                            session(\App\Http\Requests\Owner\StoreApprovalRejectionRequest::FAILURE_KEYS, [])
                        );
                    @endphp

                    @if ($errors->has('alasan_penolakan'))
                        <div class="mt-6 border-b border-hairline pb-6">
                            @foreach ($errors->get('alasan_penolakan') as $index => $message)
                                <p @if ($loop->first) id="alasan_penolakan-error" @endif class="text-base text-rust">{{ $message }}</p>
                                @if (isset($english['alasan_penolakan'][$index]))
                                    <p class="mt-1 text-base text-rust">{{ $english['alasan_penolakan'][$index] }}</p>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                    <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Vendor approval queue' : 'Antrean persetujuan vendor' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Vendor</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Event</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need' : 'Kebutuhan' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Status</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Decision' : 'Keputusan' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($queue as $relation)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px]">
                                        <a href="{{ route('vendors.show', $relation->vendor) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                            {{ $relation->vendor?->nama_vendor ?? '—' }}
                                        </a>
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $relation->event?->nama_event ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $relation->need?->nama_kebutuhan ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        {{-- The chip always carries its text: colour
                                             is never the only signal. --}}
                                        <span @class([
                                            'border border-hairline px-2 py-1',
                                            $relation->status_vendor->tone(),
                                        ])>{{ tval($relation->status_vendor->label()) }}</span>
                                    </td>
                                    <td class="relative py-3 text-[13px]">
                                        <div class="flex flex-wrap items-start gap-6">
                                            <form method="POST" action="{{ route('owner.approvals.vendor.approve', $relation) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                                    {{ $locale === 'en' ? 'Approve' : 'Setujui' }}<span class="sr-only"> — {{ $relation->vendor?->nama_vendor ?? '—' }}</span>
                                                </button>
                                            </form>

                                            {{-- The reason belongs to the row it
                                                 refuses: one field per form, so the
                                                 Owner cannot reject the wrong
                                                 relation with another row's text. --}}
                                            <form method="POST" action="{{ route('owner.approvals.vendor.reject', $relation) }}" class="flex flex-wrap items-end gap-3">
                                                @csrf
                                                <div>
                                                    <label for="alasan_penolakan_{{ $relation->id }}" class="block text-[13px] uppercase tracking-[0.14em]">
                                                        {{ $locale === 'en' ? 'Rejection reason (optional)' : 'Alasan penolakan (opsional)' }}
                                                    </label>
                                                    <input
                                                        id="alasan_penolakan_{{ $relation->id }}"
                                                        type="text"
                                                        name="alasan_penolakan"
                                                        aria-invalid="{{ $errors->has('alasan_penolakan') ? 'true' : 'false' }}"
                                                        aria-describedby="alasan_penolakan-error"
                                                        value="{{ old('alasan_penolakan') }}"
                                                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                    >
                                                </div>
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                                    {{ $locale === 'en' ? 'Reject' : 'Tolak' }}<span class="sr-only"> — {{ $relation->vendor?->nama_vendor ?? '—' }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    @if ($queue->hasPages())
                        {{-- Hand-written on purpose: Laravel's default pagination
                             views are rounded and shadowed, which the locked
                             visual direction forbids. --}}
                        <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                            @if ($queue->onFirstPage())
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
                            @else
                                <a href="{{ $queue->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                                </a>
                            @endif

                            @php
                                // The window: the first and last page always, the
                                // current page with its two neighbours. A long
                                // queue must not paint a wall of numbers.
                                $currentPage = $queue->currentPage();
                                $lastPage = $queue->lastPage();
                                $window = [];

                                for ($page = 1; $page <= $lastPage; $page++) {
                                    if ($page === 1 || $page === $lastPage || abs($page - $currentPage) <= 2) {
                                        $window[] = $page;
                                    }
                                }
                            @endphp

                            @foreach ($window as $index => $page)
                                @if ($index > 0 && $page > $window[$index - 1] + 1)
                                    {{-- Pages were skipped: the ellipsis is the
                                         marker, not a link to one of them. --}}
                                    <span aria-hidden="true" class="px-3 py-2 text-[13px] tabular-nums">…</span>
                                @endif

                                @if ($page === $currentPage)
                                    {{-- The current page is text, not a link: the
                                         absence of the action is the signal, and
                                         `aria-current` names it for assistive
                                         technology. --}}
                                    <span aria-current="page" class="border border-hairline px-3 py-2 text-[13px] tabular-nums">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $queue->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($queue->hasMorePages())
                                <a href="{{ $queue->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                                </a>
                            @else
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
                            @endif
                        </nav>

                        <p class="mt-2 text-base text-ink-70">
                            {{ $locale === 'en' ? "Page {$queue->currentPage()} of {$queue->lastPage()}" : "Halaman {$queue->currentPage()} dari {$queue->lastPage()}" }}
                        </p>
                    @endif
                @endif
            </section>

            {{-- The budget queue (Phase 4). The rejection errors live in this
                 section, above the table, so a row's reason is validated in
                 the budget context alone — one rule for both queues. --}}
            <section class="mt-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budgets' : 'Anggaran' }}</h2>

                @php
                    $budgetEnglish = \App\Http\Requests\Owner\StoreBudgetRejectionRequest::englishMessages(
                        session(\App\Http\Requests\Owner\StoreBudgetRejectionRequest::FAILURE_KEYS, [])
                    );
                @endphp

                @if ($errors->has('catatan_penolakan'))
                    <div class="mt-6 border-b border-hairline pb-6">
                        @foreach ($errors->get('catatan_penolakan') as $index => $message)
                            <p @if ($loop->first) id="catatan_penolakan-error" @endif class="text-base text-rust">{{ $message }}</p>
                            @if (isset($budgetEnglish['catatan_penolakan'][$index]))
                                <p class="mt-1 text-base text-rust">{{ $budgetEnglish['catatan_penolakan'][$index] }}</p>
                            @endif
                        @endforeach
                    </div>
                @endif

                @if ($budgetQueue->isEmpty())
                    @if ($budgetQueue->currentPage() > $budgetQueue->lastPage() && $budgetQueue->total() > 0)
                        <div class="py-16">
                            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                            <p class="mt-4">
                                <a href="{{ $budgetQueue->url($budgetQueue->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Last page' : 'Halaman terakhir' }}
                                </a>
                            </p>
                        </div>
                    @else
                        <div class="py-16">
                            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No budgets are pending.' : 'Tidak ada anggaran yang menunggu.' }}</p>
                        </div>
                    @endif
                @else
                    <div class="overflow-x-auto">
                    <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Budget approval queue' : 'Antrean persetujuan anggaran' }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Event</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget name' : 'Nama anggaran' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Category' : 'Kategori' }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em] text-right">{{ $locale === 'en' ? 'Amount' : 'Jumlah' }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Decision' : 'Keputusan' }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($budgetQueue as $budget)
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4 text-[13px]">{{ $budget->event?->nama_event ?? '—' }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $budget->nama_anggaran }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $budget->kategori_biaya }}</td>
                                    <td class="py-3 pr-4 text-[13px] text-right tabular-nums">
                                        {{ $rupiah($budget->anggaran) }}
                                    </td>
                                    <td class="relative py-3 text-[13px]">
                                        <div class="flex flex-wrap items-start gap-6">
                                            <form method="POST" action="{{ route('owner.approvals.budget.approve', $budget) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                                    {{ $locale === 'en' ? 'Approve' : 'Setujui' }}
                                                </button>
                                            </form>

                                            {{-- The reason belongs to the row it refuses: one
                                                 field per form, so the Owner cannot reject the
                                                 wrong line with another row's text. --}}
                                            <form method="POST" action="{{ route('owner.approvals.budget.reject', $budget) }}" class="flex flex-wrap items-end gap-3">
                                                @csrf
                                                <div>
                                                    <label for="catatan_penolakan_{{ $budget->id }}" class="block text-[13px] uppercase tracking-[0.14em]">
                                                        {{ $locale === 'en' ? 'Rejection reason (required)' : 'Alasan penolakan (wajib)' }}
                                                    </label>
                                                    <input
                                                        id="catatan_penolakan_{{ $budget->id }}"
                                                        type="text"
                                                        name="catatan_penolakan"
                                                        aria-invalid="{{ $errors->has('catatan_penolakan') ? 'true' : 'false' }}"
                                                        aria-describedby="catatan_penolakan-error"
                                                        value="{{ old('catatan_penolakan') }}"
                                                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                    >
                                                </div>
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                                    {{ $locale === 'en' ? 'Reject' : 'Tolak' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>

                    @if ($budgetQueue->hasPages())
                        <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                            @if ($budgetQueue->onFirstPage())
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
                            @else
                                <a href="{{ $budgetQueue->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                                </a>
                            @endif

                            @php
                                $currentPage = $budgetQueue->currentPage();
                                $lastPage = $budgetQueue->lastPage();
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
                                    <a href="{{ $budgetQueue->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach

                            @if ($budgetQueue->hasMorePages())
                                <a href="{{ $budgetQueue->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                                </a>
                            @else
                                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
                            @endif
                        </nav>

                        <p class="mt-2 text-base text-ink-70">
                            {{ $locale === 'en' ? "Page {$budgetQueue->currentPage()} of {$budgetQueue->lastPage()}" : "Halaman {$budgetQueue->currentPage()} dari {$budgetQueue->lastPage()}" }}
                        </p>
                    @endif
                @endif
            </section>
            {{-- The content queue (Phase 5). The rejection reason lands above the
                 table; the queue's failures carry their English companion --}}
            <section class="mt-8">
                <h2 class="text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Content proposals' : 'Usulan konten' }}</h2>

                {{-- The type filter: the queue mixes the tables, so the types keep
                     the Marketing's SEO backlog apart from the catalogue and the
                     gallery. --}}
                <form
                    class="mt-4 flex flex-wrap gap-6"
                    method="GET"
                    action="{{ route('owner.approvals.index') }}"
                    data-fragment-form
                    data-fragment-target="#content-queue-results"
                >
                    <div>
                        <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</label>
                        <select
                            id="jenis"
                            name="jenis"
                            class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            <option value="">{{ $locale === 'en' ? 'All types' : 'Semua jenis' }}</option>
                            @foreach ($types as $t)
                                <option value="{{ $t }}" @selected($jenis === $t)>
                                    {{ tval(\App\Content\ContentType::label($t)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-2">
                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ $locale === 'en' ? 'Filter' : 'Saring' }}
                        </button>
                    </div>
                </form>

                @if ($errors->has('alasan_penolakan'))
                    <div class="mt-6 border-b border-hairline pb-6">
                        @foreach ($errors->get('alasan_penolakan') as $index => $message)
                            <p @if ($loop->first) id="alasan_penolakan-content-error" @endif class="text-base text-rust">{{ $message }}</p>
                            @if (isset($reasonEnglish['alasan_penolakan'][$index]))
                                <p class="mt-1 text-base text-rust">{{ $reasonEnglish['alasan_penolakan'][$index] }}</p>
                            @endif
                        @endforeach
                    </div>
                @endif

                <div id="content-queue-results">
                    @include('owner.partials.content-queue-results')
                </div>
            </section>
        </main>
    </body>
</html>
