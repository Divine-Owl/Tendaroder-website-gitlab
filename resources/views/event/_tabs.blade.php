{{-- Tab content fragment for the event detail (concept/05-event-management.md). --}}
{{-- Rendered either inside #event-tabs on the show page (server-rendered tabs)
     or as the JSON fragment the JS helper injects. Receives $tab, $locale,
     $canWrite, $needs, $rupiah, $canReadBudget, $budgets, $lineSummary,
     $budgetSummary, $percent, $hasRejectedBudget, $monthLabels, $canReadVendor,
     $canWriteVendor, $eventVendors, $hasLiveNeeds. --}}
@if ($tab === 'kebutuhan')
    <section class="mt-8">
        @if ($canWrite)
            <p class="border-b border-hairline pb-6">
                <a href="{{ route('events.kebutuhan.create', $event) }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Add need' : 'Tambah Kebutuhan' }}
                </a>
            </p>
        @endif

        @if ($needs->isEmpty())
            <div class="py-16">
                <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No needs yet.' : 'Belum ada kebutuhan.' }}</p>
            </div>
        @else
            <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Event needs' : 'Kebutuhan event' }}">
                <thead>
                    <tr class="border-b border-hairline">
                        <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need name' : 'Nama kebutuhan' }}</th>
                        <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Quantity' : 'Jumlah' }}</th>
                        <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Price' : 'Harga' }}</th>
                        <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">Total</th>
                        @if ($canWrite)
                            <th scope="col" class="py-3 pl-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($needs as $need)
                        <tr class="border-b border-hairline">
                            <td class="py-3 pr-4 text-[13px]">{{ $need->nama_kebutuhan }}</td>
                            <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $need->jumlah }}</td>
                            <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($need->harga) }}</td>
                            <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($need->total()) }}</td>
                            @if ($canWrite)
                                <td class="py-3 pl-4 text-[13px]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('events.kebutuhan.edit', [$event, $need]) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                            Edit
                                        </a>

                                        {{-- A need needs no confirmation screen: the
                                             specification asks for one on the event.
                                             The plain POST is the staff screen's Revoke
                                             pattern. --}}
                                        <form method="POST" action="{{ route('events.kebutuhan.destroy', [$event, $need]) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                                {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@elseif ($tab === 'vendor')
    <section class="mt-8 border-b border-hairline pb-8">
        @if (!$canReadVendor)
            {{-- A Staff account without the vendor module gets 200 on
                 the event detail (the event module is what granted
                 access), so the event detail must render. The
                 notice is the honest refusal, not a 403. --}}
            <p class="text-base text-ink-70">
                {{ $locale === 'en' ? 'This tab holds vendor data. Your account does not have read access to the Vendor module.' : 'Tab ini memuat data vendor. Akun Anda tidak memiliki akses baca ke modul Vendor.' }}
            </p>
        @elseif ($canWriteVendor && $hasLiveNeeds)
            {{-- Hubungkan Vendor links to the create screen; Lihat is
                 not offered here because the vendor column already
                 links to the vendor detail. --}}
            <a href="{{ route('events.vendor.create', $event) }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                {{ $locale === 'en' ? 'Link a vendor' : 'Hubungkan Vendor' }}
            </a>
        @endif

        @if ($canReadVendor && $hasLiveNeeds)
            @if ($eventVendors->isEmpty())
                <p class="mt-4 text-base text-ink-70">{{ $locale === 'en' ? 'No vendors linked yet.' : 'Belum ada vendor yang terhubung.' }}</p>
            @else
                <table class="mt-4 w-full" aria-label="{{ $locale === 'en' ? 'Event vendors' : 'Vendor event' }}">
                    <thead>
                        <tr class="border-b border-hairline">
                            <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">Vendor</th>
                            <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis layanan' }}</th>
                            <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need' : 'Kebutuhan' }}</th>
                            <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">Status</th>
                            @if ($canWriteVendor)
                                <th scope="col" class="pb-2 text-left text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($eventVendors as $relation)
                            <tr class="border-b border-hairline">
                                <td class="py-3 pr-4 text-[13px]">
                                    @if ($relation->vendor)
                                        <a href="{{ route('vendors.show', $relation->vendor) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                            {{ $relation->vendor->nama_vendor }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-[13px]">{{ $relation->vendor?->jenis_vendor ?? '—' }}</td>
                                <td class="py-3 pr-4 text-[13px]">{{ $relation->need?->nama_kebutuhan ?? '—' }}</td>
                                <td class="py-3 pr-4 text-[13px]">
                                    <span @class(['border border-hairline px-2 py-1', $relation->status_vendor->tone()])>
                                        {{ tval($relation->status_vendor->label()) }}
                                    </span>
                                </td>
                                @if ($canWriteVendor)
                                    <td class="py-3 pl-4 text-[13px]">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('events.vendor.edit', [$event, $relation]) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                                {{ $locale === 'en' ? 'Edit' : 'Ubah' }}
                                            </a>

                                            {{-- A relation needs no confirmation screen: the
                                                 specification asks for one on the event. --}}
                                            <form method="POST" action="{{ route('events.vendor.destroy', [$event, $relation]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                                    {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @elseif ($canReadVendor && !$hasLiveNeeds)
            <p class="mt-4 text-base text-ink-70">
                {{ $locale === 'en' ? 'Linking a vendor is not available because this event has no needs yet.' : 'Hubungkan vendor tidak tersedia karena event ini belum memiliki kebutuhan.' }}
            </p>

            @if ($canWrite)
                <p class="mt-2 text-base text-ink-70">
                    <a href="{{ route('events.kebutuhan.create', $event) }}" class="underline">
                        {{ $locale === 'en' ? 'Add the event\'s needs first.' : 'Tambahkan kebutuhan event terlebih dahulu.' }}
                    </a>
                </p>
            @endif
        @endif
    </section>
@elseif ($tab === 'anggaran')
    <section class="mt-8">
        @if ($canWriteBudget)
            <p class="border-b border-hairline pb-6">
                <a href="{{ route('budgets.create', ['event' => $event->id]) }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Add budget' : 'Tambah Anggaran' }}
                </a>
            </p>
        @endif

        @if ($budgets->isEmpty())
            <div class="py-16">
                <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No budgets yet.' : 'Belum ada anggaran.' }}</p>
                @if ($canWriteBudget)
                    <p class="mt-6">
                        <a href="{{ route('budgets.create', ['event' => $event->id]) }}" class="underline">{{ $locale === 'en' ? 'Add the first budget' : 'Tambah anggaran pertama' }}</a>
                    </p>
                @endif
            </div>
        @else
            {{-- One block per line: its figures, its chips, its expenses. --}}
            @foreach ($budgets as $budget)
                @php
                    // One summary per line: the view never subtracts
                    // money by hand.
                    $line = $lineSummary($budget);
                @endphp

                <article class="border-b border-hairline py-8">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-medium">{{ $budget->nama_anggaran }}</h2>
                            <p class="mt-1 text-[13px]">{{ $budget->kategori_biaya }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Both statuses carry their text: colour is never the only signal. --}}
                            <span @class([
                                'border border-hairline px-2 py-1 text-[13px]',
                                $budget->status_budget->tone(),
                            ])>{{ tval($budget->status_budget->label()) }}</span>

                            <span @class([
                                'border border-hairline px-2 py-1 text-[13px]',
                                $line->statusBatas()->tone(),
                            ])>{{ tval($line->statusBatas()->label()) }}</span>
                        </div>
                    </div>

                    @if ($canApprove && $budget->status_budget->value === 'Menunggu Persetujuan')
                        <form method="POST" action="{{ route('manager.budgets.approve', $budget) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Approve' : 'Setujui' }}
                            </button>
                        </form>
                    @endif

                    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-[11px] uppercase tracking-[0.14em]">Anggaran / Budget</dt>
                            <dd class="mt-1 text-right text-[13px] tabular-nums">{{ $rupiah($budget->anggaran) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] uppercase tracking-[0.14em]">Realisasi / Spent</dt>
                            <dd class="mt-1 text-right text-[13px] tabular-nums">{{ $rupiah($line->realisasi) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] uppercase tracking-[0.14em]">Sisa / Remaining</dt>
                            <dd class="mt-1 text-right text-[13px] tabular-nums">{{ $rupiah($line->sisa()) }}</dd>
                        </div>
                    </dl>

                    @if ($canWriteBudget)
                        <p class="mt-4">
                            <a href="{{ route('budgets.pengeluaran.create', $budget) }}" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                {{ $locale === 'en' ? 'Record expenditure' : 'Catat Pengeluaran' }}
                            </a>
                        </p>
                    @endif

                    @if ($budget->expenses->isEmpty())
                        <p class="mt-4 text-[13px]">{{ $locale === 'en' ? 'No expenditure yet.' : 'Belum ada pengeluaran.' }}</p>
                    @else
                        <table class="mt-4 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Expenditure' : 'Pengeluaran' }}">
                            <thead>
                                <tr class="border-b border-hairline">
                                    <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Date' : 'Tanggal' }}</th>
                                    <th scope="col" class="py-2 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Amount' : 'Jumlah' }}</th>
                                    <th scope="col" class="py-2 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Notes' : 'Keterangan' }}</th>
                                    @if ($canWriteBudget)
                                        <th scope="col" class="py-2 pl-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($budget->expenses as $expense)
                                    <tr class="border-b border-hairline">
                                        <td class="py-2 pr-4 text-[13px] tabular-nums">
                                            {{ $expense->tanggal_pengeluaran->day }} {{ $monthLabels[$expense->tanggal_pengeluaran->format('m')] }} {{ $expense->tanggal_pengeluaran->year }}
                                        </td>
                                        <td class="py-2 pr-4 text-right text-[13px] tabular-nums">{{ $rupiah($expense->jumlah) }}</td>
                                        <td class="py-2 pr-4 text-[13px]">{{ $expense->keterangan ?: '—' }}</td>
                                        @if ($canWriteBudget)
                                            <td class="py-2 pl-4 text-[13px]">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="{{ route('budgets.pengeluaran.edit', [$budget, $expense]) }}" class="inline-flex min-h-[44px] items-center underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ $locale === 'en' ? 'Edit' : 'Ubah' }}</a>

                                                    {{-- An expenditure needs no confirmation screen: the
                                                         specification asks for one on the event delete
                                                         only. --}}
                                                    <form method="POST" action="{{ route('budgets.pengeluaran.destroy', [$budget, $expense]) }}">
                                                        @csrf
                                                        <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">
                                                            {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </article>
            @endforeach

            {{-- The event's trailer: the ledger block the visual direction
                 names, two hairlines above the total. --}}
            <div class="mt-8">
                <div class="border-t border-b border-hairline py-1"></div>

                <dl class="mt-4">
                    <div class="flex items-baseline justify-between border-b border-hairline pb-3">
                        <dt>
                            <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Total budget' : 'Total anggaran' }}</span>
                        </dt>
                        <dd class="text-2xl tabular-nums">{{ $rupiah($budgetSummary->anggaran) }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between border-b border-hairline py-3">
                        <dt>
                            <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Total spent' : 'Total realisasi' }}</span>
                        </dt>
                        <dd class="text-2xl tabular-nums">{{ $rupiah($budgetSummary->realisasi) }}</dd>
                    </div>

                    <div class="flex items-baseline justify-between border-b border-hairline py-3">
                        <dt>
                            <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Remaining' : 'Sisa' }}</span>
                        </dt>
                        <dd class="text-2xl tabular-nums">{{ $rupiah($budgetSummary->sisa()) }}</dd>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <dt>
                            <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Percentage' : 'Persentase' }}</span>
                        </dt>
                        <dd class="flex items-center gap-3">
                            <span class="text-2xl tabular-nums">{{ $percent($budgetSummary->usagePercentTenths()) }}</span>
                            <span @class([
                                'border border-hairline px-2 py-1 text-[13px]',
                                $budgetSummary->statusBatas()->tone(),
                            ])>{{ tval($budgetSummary->statusBatas()->label()) }}</span>
                        </dd>
                    </div>
                </dl>

                @if ($hasRejectedBudget)
                    <p class="mt-4 text-[13px]">{{ $locale === 'en' ? 'Rejected budgets are excluded from these totals.' : 'Anggaran yang ditolak tidak dihitung dalam total.' }}</p>
                @endif
            </div>
        @endif
    </section>
@endif
