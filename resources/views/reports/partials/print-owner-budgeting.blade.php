{{-- The Owner's budgeting report's print body: the frozen trailer over the
     whole frozen set, then the frozen lines themselves with the variance
     beside them.

     The figures are the approved ones — they do not move when a later
     expense or a re-priced line lands. What moves is the variance column:
     the remaining the Owner approved against the remaining there is now
     (concept/07-budgeting.md:76-92). --}}

@php
    $summary = $builder->summary();
    $rows = $builder->frozenRows();
    $excluded = $builder->excludedCount();
@endphp

<section>
    <table aria-label="{{ app()->getLocale() === 'en' ? 'Budget summary' : 'Ringkasan anggaran' }}">
        <thead>
            <tr>
                <th scope="col" class="num">Anggaran</th>
                <th scope="col" class="num">Realisasi</th>
                <th scope="col" class="num">Sisa</th>
                <th scope="col" class="num">Persentase</th>
                <th scope="col">Status Batas</th>
                <th scope="col" class="num">Selisih / Variance</th>
            </tr>
        </thead>
        <tbody>
            <tr class="double-rule">
                <td class="num">{{ $rupiah($summary['anggaran']) }}</td>
                <td class="num">{{ $rupiah($summary['realisasi']) }}</td>
                <td class="num">{{ $rupiah($summary['sisa']) }}</td>
                <td class="num">{{ $percent($summary['tenths']) }}</td>
                <td>
                    {{-- The chip always carries its text: colour is never
                         the only signal. --}}
                    <span @class(['chip', $summary['batas']->tone()])>{{ tval($summary['batas']->label()) }}</span>
                </td>
                <td class="num">
                    @if ($summary['selisih'] === 0)
                        <span>0</span>
                    @else
                        <span class="text-rust">{{ $signedRupiah($summary['selisih']) }}</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
</section>

<section>
    @if ($rows === [])
        <p class="note">Tidak ada data pada filter ini.</p>
        <p class="note">No data for this filter.</p>
    @else
        <table aria-label="{{ app()->getLocale() === 'en' ? 'Expenditure list' : 'Daftar pengeluaran' }}">
            <thead>
                <tr>
                    <th scope="col">Event</th>
                    <th scope="col">Kategori Biaya</th>
                    <th scope="col" class="num">Anggaran</th>
                    <th scope="col" class="num">Realisasi</th>
                    <th scope="col" class="num">Sisa</th>
                    <th scope="col" class="num">Persentase</th>
                    <th scope="col">Status Batas</th>
                    <th scope="col" class="num">Selisih / Variance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    @php
                        // One frozen line: the approved figures and the
                        // variance, which is the only live thing on this
                        // sheet.
                        $line = $builder->line($row);
                    @endphp
                    <tr>
                        <td>{{ $line['nama_event'] }}</td>
                        <td>{{ $line['kategori_biaya'] }}</td>
                        <td class="num">{{ $rupiah($line['anggaran']) }}</td>
                        <td class="num">{{ $rupiah($line['realisasi']) }}</td>
                        <td class="num">{{ $rupiah($line['sisa']) }}</td>
                        <td class="num">{{ $percent($line['tenths']) }}</td>
                        <td>
                            <span @class(['chip', $line['batas']->tone()])>{{ tval($line['batas']->label()) }}</span>
                        </td>
                        <td class="num">
                            @if ($line['selisih'] === null)
                                {{-- A deactivated line has no live figure to
                                     subtract from: it shows its frozen
                                     figures and says that it is gone. --}}
                                <span>—</span>
                                <span class="chip text-ink-70">{{ $copy['deactivated']['id'] }} / {{ $copy['deactivated']['en'] }}</span>
                            @elseif ($line['selisih'] === 0)
                                <span>0</span>
                            @else
                                {{-- The variance is signed and rust: the
                                     change is never colour alone, and the
                                     sign is never left out. --}}
                                <span class="text-rust">{{ $signedRupiah($line['selisih']) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($excluded > 0)
        {{-- A line that was never approved has no approved figure, so it is
             not here. The sheet says how many there are, so a line that
             vanished is never a mystery
             (concept/08-reports-audit.md:58-70). --}}
        @php
            $excludedCopy = $copy[$excluded === 1 ? 'excluded_one' : 'excluded_many'];
        @endphp
        <p class="note">{{ str_replace('{n}', $excluded, $excludedCopy['id']) }}</p>
        <p class="note">{{ str_replace('{n}', $excluded, $excludedCopy['en']) }}</p>
    @endif
</section>
