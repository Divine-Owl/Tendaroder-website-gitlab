<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Public content' : 'Konten publik' }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-6xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Public content' : 'Konten publik' }}</h1>
                <p class="mt-1 text-base text-ink-70">The public content register</p>
            </header>

            @if ($notice)
                {{-- The screen's own notice: the pair the notice map carries. --}}
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ $notice['id'] }}</p>
                    <p class="mt-1 text-base text-ink-70">{{ $notice['en'] }}</p>
                </div>
            @endif

            <div class="mt-8">
                @if ($canWrite)
                    <a href="{{ route('content.create', $types[0]) }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval($copy['propose']) }}
                    </a>
                @endif
            </div>

            <form class="mt-8 flex flex-wrap gap-6" method="GET" action="{{ route('content.index') }}">
                <div>
                    <label for="type" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['kind']) }}</label>
                    <p class="mt-1 text-base text-ink-70">Type</p>
                    <select
                        id="type"
                        name="type"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">Semua jenis / All types</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected($jenis === $t)>
                                {{ \App\Content\ContentType::label($t)['id'] }} / {{ \App\Content\ContentType::label($t)['en'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-[13px] uppercase tracking-[0.14em]">Status</label>
                    <p class="mt-1 text-base text-ink-70">Status</p>
                    <select
                        id="status"
                        name="status"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($statusChoices as $choice)
                            <option value="{{ $choice['value'] }}" @selected($status === $choice['value'])>
                                {{ $choice['label']['id'] }} / {{ $choice['label']['en'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- The house's caps button: no submit control lives here. --}}
                <div class="mt-2">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Saring / Filter
                    </button>
                </div>
            </form>

            <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Content list' : 'Daftar konten' }}">
                <thead>
                    <tr class="border-b border-hairline">
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Id</th>
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</th>
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Summary' : 'Ringkasan' }}</th>
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Status' : 'Status' }}</th>
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Author' : 'Penulis' }}</th>
                        <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Last modified' : 'Terakhir diubah' }}</th>
                        <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actions' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($content as $row)
                        <tr class="border-b border-hairline">
                            <td class="py-3 pr-4 text-[13px]">{{ $row->id }}</td>
                            <td class="py-3 pr-4 text-[13px]">
                                {{ \App\Content\ContentType::label($row->jenis_konten)['id'] }}
                                <span class="text-ink-70"> / {{ \App\Content\ContentType::label($row->jenis_konten)['en'] }}</span>
                            </td>
                            <td class="py-3 pr-4 text-[13px]">{{ $row->judul }}</td>
                            <td class="py-3 pr-4 text-[13px]">
                                @if ($row->ringkasan !== null)
                                    <p class="text-[13px] text-ink-70">{{ $row->ringkasan }}</p>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-[13px]">
                                @php
                                    // The union joins the rows of the types — the enum
                                    // rows read the status as a string: row by the
                                    // row, the value the row stored and the label
                                    // the interface carries.
                                    $status = $row->status instanceof \App\Enums\KontenStatus
                                        ? $row->status
                                        : \App\Enums\KontenStatus::tryFrom((string) $row->status);
                                @endphp
                                @if ($status !== null)
                                    <span @class([
                                        'border border-hairline px-2 py-1',
                                        $statusTones[$status->value],
                                    ])>
                                        {{ $status->label()['id'] }}
                                    </span>
                                @else
                                    <span class="border border-hairline px-2 py-1 text-ink-70">
                                        —
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-[13px]">{{ $authorNames[$row->penulis_id] ?? '—' }}</td>
                            <td class="py-3 text-[13px]">{{ \App\Support\Tanggal::panjang($row->updated_at) }}</td>
                            <td class="py-3 text-[13px]">
                                @if ($canWrite)
                                    <a href="{{ route('content.edit', [$row->jenis_konten, $row->id]) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Edit' : 'Ubah' }}</a>
                                    <a href="{{ route('content.delete', [$row->jenis_konten, $row->id]) }}" class="ml-4 inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                        {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center">
                                <p class="text-base text-ink-70">{{ tval($copy['noProposals']) }}</p>
                                <p class="mt-1 text-base text-ink-70">No proposals yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($content->hasPages())
                <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
                    @if ($content->onFirstPage())
                        <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['previous']) }}</span>
                    @else
                        <a href="{{ $content->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ tval($copy['previous']) }}
                        </a>
                    @endif

                    @php
                        $currentPage = $content->currentPage();
                        $lastPage = $content->lastPage();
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
                            <a href="{{ $content->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach

                    @if ($content->hasMorePages())
                        <a href="{{ $content->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                            {{ tval($copy['next']) }}
                        </a>
                    @else
                        <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['next']) }}</span>
                    @endif
                </nav>

                <p class="mt-2 text-base text-ink-70">
                    {{ tval($copy['pageWord']) }} {{ $content->currentPage() }} {{ tval($copy['ofWord']) }} {{ $content->lastPage() }}
                </p>
                <p class="mt-1 text-base text-ink-70">
                    Page {{ $content->currentPage() }} of {{ $content->lastPage() }}
                </p>
            @endif
        </main>
    </body>
</html>
