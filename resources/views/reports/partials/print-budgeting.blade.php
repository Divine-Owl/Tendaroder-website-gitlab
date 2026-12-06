{{-- The budgeting report's print body: the ledger trailer over the whole
     filtered set, then the lines themselves.

     The trailer reads like a ledger head: the double rule above the total
     row, and tabular figures
     (concept/11-ui-visual-direction.md:266-267). --}}

@php
    $summary = $builder->summary();
    $budgets = $builder->query()->get();
@endphp

<section>
    <table aria-label="{{ app()->getLocale() === 'en' ? 'Budget detail' : 'Rincian anggaran' }}">
        <thead>
            <tr>
                <th scope="col" class="num">Anggaran</th>
                <th scope="col" class="num">Realisasi</th>
                <th scope="col" class="num">Sisa</th>
                <th scope="col" class="num">Persentase</th>
                <th scope="col">Status Batas</th>
            </tr>
        </thead>
        <tbody>
            <tr class="double-rule">
                <td class="num">{{ $rupiah($summary->anggaran) }}</td>
                <td class="num">{{ $rupiah($summary->realisasi) }}</td>
                <td class="num">{{ $rupiah($summary->sisa()) }}</td>
                <td class="num">{{ $percent($summary->usagePercentTenths()) }}</td>
                <td>
                    {{-- The chip always carries its text: colour is never
                         the only signal. --}}
                    <span @class(['chip', $summary->statusBatas()->tone()])>{{ tval($summary->statusBatas()->label()) }}</span>
                </td>
            </tr>
        </tbody>
    </table>
</section>

<section>
    @if ($budgets->isEmpty())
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
                </tr>
            </thead>
            <tbody>
                @foreach ($budgets as $budget)
                    @php
                        // One line's figures, from the one home of the
                        // arithmetic: the view never subtracts money by hand.
                        $figures = $builder->line($budget);
                    @endphp
                    <tr>
                        <td>{{ $budget->event->nama_event }}</td>
                        <td>{{ $budget->kategori_biaya }}</td>
                        <td class="num">{{ $rupiah($figures['anggaran']) }}</td>
                        <td class="num">{{ $rupiah($figures['realisasi']) }}</td>
                        {{-- A negative remaining shows its minus sign: the
                             overspend is never hidden. --}}
                        <td class="num">{{ $rupiah($figures['sisa']) }}</td>
                        <td class="num">{{ $percent($figures['tenths']) }}</td>
                        <td>
                            <span @class(['chip', $figures['batas']->tone()])>{{ tval($figures['batas']->label()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($builder->hasRejectedLine())
        {{-- A refused line stays visible, but its money is outside the plan.
             The sheet says so, so the smaller total is never read as an
             error. --}}
        <p class="note">Anggaran yang ditolak tidak dihitung dalam total.</p>
        <p class="note">Rejected budgets are excluded from these totals.</p>
    @endif
</section>
