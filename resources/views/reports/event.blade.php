{{-- The event report's body (concept/08-reports-audit.md:38-46,
     concept/pages/reports.md:25-29): the count per status above the table,
     then the events themselves. --}}

<section class="mt-8 border-b border-hairline pb-6" aria-label="Ringkasan event / Event summary">
    <div class="grid gap-y-6 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($builder->statusSummary() as $entry)
            {{-- The figures are separated by rules, never by shadows
                 (concept/11-ui-visual-direction.md:261-262). --}}
            <div @class([
                'sm:pr-6' => $loop->first,
                'sm:border-l sm:border-hairline sm:px-6' => ! $loop->first,
            ])>
                <span class="block text-2xl tabular-nums">{{ $entry['count'] }}</span>
                <span class="mt-1 block text-[13px] uppercase tracking-[0.14em]">{{ tval($entry['status']->label()) }}</span>
            </div>
        @endforeach

        <div class="sm:border-l sm:border-hairline sm:px-6">
            <span class="block text-2xl tabular-nums">{{ $builder->total() }}</span>
            <span class="mt-1 block text-[13px] uppercase tracking-[0.14em]">Total</span>
        </div>
    </div>
</section>

@php
    // The filters travel with the pagination links, so a visitor who
    // narrowed the report does not land on page 2 of the unfiltered one.
    $events = $builder->rows()->appends($filters->toQueryString());
@endphp

@if ($events->isEmpty())
    @if ($events->currentPage() > $events->lastPage() && $events->total() > 0)
        {{-- Laravel does not clamp `?page=`: a page past the last yields an
             empty page although the register still holds events. Saying
             "no data" there would be a lie, so the screen names the real
             condition. --}}
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
            <p class="mt-4">
                <a href="{{ $events->url($events->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    Halaman terakhir / Last page
                </a>
            </p>
        </div>
    @elseif (! $filters->isFiltered())
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No data yet.' : 'Belum ada data.' }}</p>
        </div>
    @else
        <div class="py-16">
            <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No data for this filter.' : 'Tidak ada data pada filter ini.' }}</p>
        </div>
    @endif
@else
    <div class="overflow-x-auto">
    <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Event list' : 'Daftar event' }}">
        <thead>
            <tr class="border-b border-hairline">
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">ID</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Date' : 'Tanggal' }}</th>
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Location' : 'Lokasi' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($events as $event)
                <tr class="border-b border-hairline">
                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $event->id }}</td>
                    <td class="py-3 pr-4 text-[13px]">{{ $event->nama_event }}</td>
                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                        {{ $event->tanggal_event->day }} {{ $monthLabels[$event->tanggal_event->format('m')] }} {{ $event->tanggal_event->year }}
                    </td>
                    <td class="py-3 pr-4 text-[13px]">{{ $event->lokasi }}</td>
                    <td class="py-3 text-[13px]">
                        {{-- The chip always carries its text: colour is never
                             the only signal. --}}
                        <span @class([
                            'border border-hairline px-2 py-1',
                            $event->status_event->tone(),
                        ])>{{ tval($event->status_event->label()) }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    <x-pagination :paginator="$events" />
@endif
