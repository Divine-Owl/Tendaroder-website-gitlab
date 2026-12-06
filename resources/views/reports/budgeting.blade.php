{{-- The budgeting report's body (concept/08-reports-audit.md:58-64,
     concept/pages/reports.md:38-44): the ledger trailer over the whole
     filtered set, then the lines themselves. --}}

<section class="mt-8" aria-label="Total anggaran / Total budget">
    @php
        $summary = $builder->summary();
    @endphp

    {{-- The total block reads like a ledger head: the double rule above the
         total row, and tabular figures
         (concept/11-ui-visual-direction.md:266-267). --}}
    <div class="overflow-x-auto">
    <table class="w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Budget totals' : 'Total anggaran' }}">
        <thead>
            <tr class="border-b border-hairline">
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget' : 'Anggaran' }}</th>
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actual' : 'Realisasi' }}</th>
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Remaining' : 'Sisa' }}</th>
                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Percentage' : 'Persentase' }}</th>
                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Limit status' : 'Status Batas' }}</th>
            </tr>
        </thead>
        <tbody>
            <tr class="border-t border-double border-hairline">
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary->anggaran) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary->realisasi) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary->sisa()) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $percent($summary->usagePercentTenths()) }}</td>
                <td class="py-3 text-[13px]">
                    {{-- The chip always carries its text: colour is never
                         the only signal. --}}
                    <span @class([
                        'border border-hairline px-2 py-1',
                        $summary->statusBatas()->tone(),
                    ])>{{ tval($summary->statusBatas()->label()) }}</span>
                </td>
            </tr>
        </tbody>
    </table>
    </div>
</section>

<section class="mt-8" aria-label="Daftar anggaran / Budget rows">
    @php
        $budgets = $builder->rows()->appends($filters->toQueryString());
    @endphp

    @if ($budgets->isEmpty())
        @if ($budgets->currentPage() > $budgets->lastPage() && $budgets->total() > 0)
            <div class="py-16">
                <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                <p class="mt-4">
                    <a href="{{ $budgets->url($budgets->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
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
        <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Budget list' : 'Daftar anggaran' }}">
            <thead>
                <tr class="border-b border-hairline">
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Event</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Cost category' : 'Kategori Biaya' }}</th>
                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Budget' : 'Anggaran' }}</th>
                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actual' : 'Realisasi' }}</th>
                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Remaining' : 'Sisa' }}</th>
                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Percentage' : 'Persentase' }}</th>
                    <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Limit status' : 'Status Batas' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($budgets as $budget)
                    @php
                        // One line's figures, from the one home of the
                        // arithmetic: the view never subtracts money by hand.
                        $figures = $builder->line($budget);
                    @endphp
                    <tr class="border-b border-hairline">
                        <td class="py-3 pr-4 text-[13px]">{{ $budget->event->nama_event }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $budget->kategori_biaya }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($figures['anggaran']) }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($figures['realisasi']) }}</td>
                        {{-- A negative remaining shows its minus sign: the
                             overspend is never hidden. --}}
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($figures['sisa']) }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $percent($figures['tenths']) }}</td>
                        <td class="py-3 text-[13px]">
                            {{-- Two statuses, two chips: the approval and the
                                 limit. Each carries its text, so colour is
                                 never the only signal. --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class([
                                    'border border-hairline px-2 py-1',
                                    $budget->status_budget->tone(),
                                ])>{{ tval($budget->status_budget->label()) }}</span>

                                <span @class([
                                    'border border-hairline px-2 py-1',
                                    $figures['batas']->tone(),
                                ])>{{ tval($figures['batas']->label()) }}</span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <x-pagination :paginator="$budgets" />
    @endif

    @if ($builder->hasRejectedLine())
        {{-- A refused line stays visible, but its money is outside the plan.
             The screen says so, so the smaller total is never read as an
             error. --}}
        <p class="mt-6 text-base text-ink-70">{{ $locale === 'en' ? 'Rejected budgets are excluded from these totals.' : 'Anggaran yang ditolak tidak dihitung dalam total.' }}</p>
    @endif
</section>
