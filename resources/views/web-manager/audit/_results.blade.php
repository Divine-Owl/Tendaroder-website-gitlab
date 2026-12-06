{{-- The audit register's results: the empty states and the rows
     (concept/pages/web-manager.md:168-174). Rendered by the full page and by
     the filter form's fragment swap — both pass the same `$rows`, `$actors`
     and `$filters`. --}}

@php
    // The filters that survive into the links are the ones that are actually
    // set. The shortcut's "my actions" state is its own filter.
    $kueri = array_filter([
        'aktor' => $filters['aktor'],
        'entitas' => $filters['entitas'],
        'aksi' => $filters['aksi'],
        'dari' => $filters['dari'],
        'sampai' => $filters['sampai'],
    ], fn ($value): bool => $value !== null);

    $adaFilter = $kueri !== [] || $filters['saya'];
@endphp

@if ($rows->isEmpty())
    @if ($adaFilter)
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No records match these filters.' : 'Tidak ada catatan yang cocok dengan filter ini.' }}</p>

            <p class="mt-4">
                <a href="{{ route('admin.audit.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                </a>
            </p>
        </div>
    @else
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No audit records yet.' : 'Belum ada catatan audit.' }}</p>
        </div>
    @endif
@else
    {{-- The count of the register: a figure of its own,
         right-aligned and tabular, above the table it belongs
         to. --}}
    <div class="mt-8 flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-4">
        <p class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Records' : 'Catatan' }}</p>
        <p class="text-[28px] leading-none tabular-nums text-right">{{ $rows->total() }}</p>
    </div>

    <table class="mt-0 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Audit log' : 'Log audit' }}">
        <thead>
            <tr class="border-b border-hairline">
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Time' : 'Waktu' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entity' : 'Entitas' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Id' : 'Id' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Before' : 'Sebelum' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'After' : 'Sesudah' }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php
                    // A missing actor renders `#id` and the
                    // stored role slug: the log outlives the
                    // account.
                    $aktor = $actors->get($row->actor_id);
                @endphp
                <tr class="border-b border-hairline">
                    <td class="py-3 pr-4 text-[13px] tabular-nums">
                        {{ $row->timestamp->format('d/m/Y H:i') }}
                    </td>

                    <td class="py-3 pr-4 text-[13px]">
                        @if ($aktor)
                            <span class="block">{{ $aktor->nama }}</span>
                        @else
                            <span class="block">#{{ $row->actor_id }}</span>
                        @endif
                        <span class="block">{{ $row->actor_role->value }}</span>
                    </td>

                    <td class="py-3 pr-4 text-[13px]">{{ $row->action }}</td>

                    <td class="py-3 pr-4 text-[13px]">{{ $row->entity }}</td>

                    <td class="py-3 pr-4 text-[13px] tabular-nums">
                        {{ $row->entity_id ?? '—' }}
                    </td>

                    <td class="py-3 pr-4 text-[13px]">
                        @if ($row->before_value === null)
                            <span>—</span>
                        @else
                            <details>
                                <summary class="underline">{{ $locale === 'en' ? 'View' : 'Lihat' }}</summary>
                                <pre class="mt-2 whitespace-pre-wrap break-words text-[12px]">{{ \Illuminate\Support\Str::limit((string) json_encode($row->before_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 2000) }}</pre>
                            </details>
                        @endif
                    </td>

                    <td class="py-3 text-[13px]">
                        @if ($row->after_value === null)
                            <span>—</span>
                        @else
                            <details>
                                <summary class="underline">{{ $locale === 'en' ? 'View' : 'Lihat' }}</summary>
                                <pre class="mt-2 whitespace-pre-wrap break-words text-[12px]">{{ \Illuminate\Support\Str::limit((string) json_encode($row->after_value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 2000) }}</pre>
                            </details>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($rows->hasPages())
        {{-- Hand-written on purpose: Laravel's default pagination
             views are rounded and shadowed, which the locked
             visual direction forbids. --}}
        <nav class="mt-8 flex flex-wrap items-center gap-2 border-t border-hairline pt-6" aria-label="Navigasi halaman / Pagination">
            @if ($rows->onFirstPage())
                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}</span>
            @else
                <a href="{{ $rows->previousPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Previous' : 'Sebelumnya' }}
                </a>
            @endif

            @php
                // The window: the first and last page always, the
                // current page with its two neighbours.
                $currentPage = $rows->currentPage();
                $lastPage = $rows->lastPage();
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
                    <a href="{{ $rows->url($page) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $page }}
                    </a>
                @endif
            @endforeach

            @if ($rows->hasMorePages())
                <a href="{{ $rows->nextPageUrl() }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Next' : 'Berikutnya' }}
                </a>
            @else
                <span class="px-3 py-2 text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Next' : 'Berikutnya' }}</span>
            @endif
        </nav>

        <p class="mt-2 text-base text-ink-70">
            {{ $locale === 'en' ? "Page {$rows->currentPage()} of {$rows->lastPage()}" : "Halaman {$rows->currentPage()} dari {$rows->lastPage()}" }}
        </p>
    @endif
@endif
