{{-- The Owner's budgeting report: the frozen trailer over the whole frozen
     set, then the frozen lines themselves with the variance beside them.

     The figures are the approved ones — they do not move when a later
     expense or a re-priced line lands. What moves is the variance column:
     the remaining the Owner approved against the remaining there is now
     (concept/07-budgeting.md:76-92). --}}

<section class="mt-8" aria-label="{{ $copy['budget_total']['id'] }} / {{ $copy['budget_total']['en'] }}">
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
                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Limit status' : 'Status Batas' }}</th>
                <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">Selisih / Variance</th>
            </tr>
        </thead>
        <tbody>
            <tr class="border-t border-double border-hairline">
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary['anggaran']) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary['realisasi']) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($summary['sisa']) }}</td>
                <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $percent($summary['tenths']) }}</td>
                <td class="py-3 pr-4 text-[13px]">
                    {{-- The chip always carries its text: colour is never
                         the only signal. --}}
                    <span @class([
                        'border border-hairline px-2 py-1',
                        $summary['batas']->tone(),
                    ])>{{ tval($summary['batas']->label()) }}</span>
                </td>
                <td class="py-3 text-right text-[13px] tabular-nums">
                    @if ($summary['selisih'] === 0)
                        <span>0</span>
                    @else
                        <span class="text-rust">{{ $signedRupiah($summary['selisih']) }}</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>
    </div>
</section>

<section class="mt-8" aria-label="{{ $copy['budget_rows']['id'] }} / {{ $copy['budget_rows']['en'] }}">
    @php
        $budgets = $builder->rows()->appends($filters->toQueryString());
        $excluded = $builder->excludedCount();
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
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Limit status' : 'Status Batas' }}</th>
                    <th scope="col" class="py-3 text-right text-[11px] uppercase tracking-[0.14em]">Selisih / Variance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($budgets as $budget)
                    @php
                        // One frozen line: the approved figures and the
                        // variance, which is the only live thing on this
                        // screen.
                        $line = $builder->line($budget);
                    @endphp
                    <tr class="border-b border-hairline">
                        <td class="py-3 pr-4 text-[13px]">{{ $line['nama_event'] }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $line['kategori_biaya'] }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($line['anggaran']) }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($line['realisasi']) }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($line['sisa']) }}</td>
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $percent($line['tenths']) }}</td>
                        <td class="py-3 pr-4 text-[13px]">
                            {{-- The frozen limit status, as a chip: it
                                 always carries its text, so colour is never
                                 the only signal. --}}
                            <span @class([
                                'border border-hairline px-2 py-1',
                                $line['batas']->tone(),
                            ])>{{ tval($line['batas']->label()) }}</span>
                        </td>
                        <td class="py-3 text-right text-[13px] tabular-nums">
                            @if ($line['selisih'] === null)
                                {{-- A deactivated line has no live figure to
                                     subtract from: it shows its frozen
                                     figures and says that it is gone. --}}
                                <span>—</span>
                                <span class="ml-2 border border-hairline px-2 py-1 text-ink-70">{{ tval($copy['deactivated']) }}</span>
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
        </div>
    @endif

    @if ($excluded > 0)
        {{-- A line that was never approved has no approved figure, so it is
             not here. The screen says how many there are, so a line that
             vanished is never a mystery
             (concept/08-reports-audit.md:58-70). --}}
        @php
            $excludedCopy = $copy[$excluded === 1 ? 'excluded_one' : 'excluded_many'];
        @endphp
        <p class="mt-6 text-base text-ink-70">{{ str_replace('{n}', $excluded, tval($excludedCopy)) }}</p>
    @endif

    @if (! $budgets->isEmpty())
        <x-pagination :paginator="$budgets" />
    @endif
</section>
