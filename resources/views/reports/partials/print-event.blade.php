{{-- The event report's print body: the count per status above the table,
     then the events themselves.

     The whole filtered set, never a page of it: the export is the set, and
     a sheet that carried one page of it would say less than the screen
     does (concept/pages/reports.md:63-67). --}}

@php
    $events = $builder->query()->get();
@endphp

<section class="summary">
    @foreach ($builder->statusSummary() as $entry)
        <div class="summary-cell">
            <span class="figure">{{ $entry['count'] }}</span>
            <span class="caption">{{ tval($entry['status']->label()) }}</span>
        </div>
    @endforeach

    <div class="summary-cell">
        <span class="figure">{{ $builder->total() }}</span>
        <span class="caption">Total</span>
    </div>
</section>

@if ($events->isEmpty())
    <p class="note">Tidak ada data pada filter ini.</p>
    <p class="note">No data for this filter.</p>
@else
    <table aria-label="{{ app()->getLocale() === 'en' ? 'Event detail' : 'Rincian event' }}">
        <thead>
            <tr>
                <th scope="col" class="num">ID</th>
                <th scope="col">Nama</th>
                <th scope="col" class="num">Tanggal</th>
                <th scope="col">Lokasi</th>
                <th scope="col">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($events as $event)
                <tr>
                    <td class="num">{{ $event->id }}</td>
                    <td>{{ $event->nama_event }}</td>
                    <td class="num">{{ $event->tanggal_event->day }} {{ $monthLabels[$event->tanggal_event->format('m')] }} {{ $event->tanggal_event->year }}</td>
                    <td>{{ $event->lokasi }}</td>
                    <td>
                        {{-- The chip always carries its text: colour is
                             never the only signal. --}}
                        <span @class(['chip', $event->status_event->tone()])>{{ tval($event->status_event->label()) }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
