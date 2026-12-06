{{-- The approval center's content queue: the empty states and the rows
     (concept/pages/owner-approvals.md). Rendered by the full page and by the
     content type filter's fragment swap — both pass the same `$contentQueue`,
     `$statusTones` and `$authorNames`. --}}

@if ($contentQueue->isEmpty())
    @if ($contentQueue->currentPage() > $contentQueue->lastPage() && $contentQueue->total() > 0)
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
            <p class="mt-4">
                <a href="{{ $contentQueue->url($contentQueue->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Last page' : 'Halaman terakhir' }}
                </a>
            </p>
        </div>
    @else
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No content proposals are pending.' : 'Belum ada usulan konten.' }}</p>
        </div>
    @endif
@else
    <div class="overflow-x-auto">
    <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Content approval queue' : 'Antrean persetujuan konten' }}">
        <thead>
            <tr class="border-b border-hairline">
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Type' : 'Jenis' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Title' : 'Judul' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Summary' : 'Ringkasan' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Status</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Author' : 'Penulis' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Last modified' : 'Terakhir diubah' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Decision' : 'Keputusan' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($contentQueue as $row)
                <tr class="border-b border-hairline">
                    <td class="py-3 pr-4 text-[13px]">
                        {{ tval(\App\Content\ContentType::label($row->jenis_konten)) }}
                    </td>
                    <td class="py-3 pr-4 text-[13px]">{{ $row->judul }}</td>
                    <td class="py-3 pr-4 text-[13px]">
                        @if ($row->ringkasan !== null)
                            <p class="text-[13px] text-ink-70">{{ $row->ringkasan }}</p>
                        @endif
                    </td>
                    <td class="py-3 pr-4 text-[13px]">
                        @php
                            // The union joins the rows of the types — the rows carry
                            // the status as a string: the value the row stored and
                            // the label the interface carries.
                            $status = $row->status instanceof \App\Enums\KontenStatus
                                ? $row->status
                                : \App\Enums\KontenStatus::tryFrom((string) $row->status);
                        @endphp
                        @if ($status !== null)
                            <span @class([
                                'border border-hairline px-2 py-1',
                                $statusTones[$status->value],
                            ])>
                                {{ tval($status->label()) }}
                            </span>
                        @else
                            <span class="border border-hairline px-2 py-1 text-ink-70">
                                —
                            </span>
                        @endif
                    </td>
                    <td class="py-3 pr-4 text-[13px]">{{ $authorNames[$row->penulis_id] ?? '—' }}</td>
                    <td class="py-3 text-[13px]">{{ \App\Support\Tanggal::panjang($row->updated_at) }}</td>
                    <td class="relative py-3 text-[13px]">
                        <div class="flex flex-wrap items-start gap-6">
                            <form method="POST" action="{{ route('owner.approvals.content.approve', [$row->jenis_konten, $row->id]) }}">
                                @csrf
                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Approve' : 'Setujui' }}<span class="sr-only"> — {{ $row->judul }}</span>
                                </button>
                            </form>

                            <form method="POST" action="{{ route('owner.approvals.content.reject', [$row->jenis_konten, $row->id]) }}" class="flex flex-wrap items-end gap-3">
                                @csrf
                                <div>
                                    <label for="alasan_penolakan_{{ $row->id }}" class="block text-[13px] uppercase tracking-[0.14em]">
                                        {{ $locale === 'en' ? 'Rejection reason (required)' : 'Alasan penolakan (wajib)' }}
                                    </label>
                                    <input
                                        id="alasan_penolakan_{{ $row->id }}"
                                        type="text"
                                        name="alasan_penolakan"
                                        aria-invalid="{{ $errors->has('alasan_penolakan') ? 'true' : 'false' }}"
                                        aria-describedby="alasan_penolakan-content-error"
                                        value="{{ old('alasan_penolakan') }}"
                                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    >
                                </div>
                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                    {{ $locale === 'en' ? 'Reject' : 'Tolak' }}<span class="sr-only"> — {{ $row->judul }}</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    {{-- Hand-written on purpose: Laravel's default pagination
         views are rounded and shadowed, which the locked visual
         direction forbids. --}}
    @if ($contentQueue->hasPages())
        <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
            @if ($contentQueue->onFirstPage())
                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
            @else
                <a href="{{ $contentQueue->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                </a>
            @endif

            @php
                // The window: the first and last page always, the
                // current page with its two neighbours. A long
                // queue must not paint a wall of numbers.
                $currentPage = $contentQueue->currentPage();
                $lastPage = $contentQueue->lastPage();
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
                    <a href="{{ $contentQueue->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if ($contentQueue->hasMorePages())
                <a href="{{ $contentQueue->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                </a>
            @else
                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
            @endif
        </nav>

        <p class="mt-2 text-base text-ink-70">
            {{ $locale === 'en' ? "Page {$contentQueue->currentPage()} of {$contentQueue->lastPage()}" : "Halaman {$contentQueue->currentPage()} dari {$contentQueue->lastPage()}" }}
        </p>
    @endif
@endif
