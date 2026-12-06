{{-- The Owner's vendor report: the live register, and the cooperation block
     read from the approval snapshots.

     Two readings, because the two facts are frozen differently: a contact
     number does not need freezing, a cooperation decision does
     (concept/06-vendor-management.md:56-70). --}}

<section class="mt-8" aria-label="{{ $copy['register']['id'] }} / {{ $copy['register']['en'] }}">
    <h3 class="text-lg font-medium">{{ tval($copy['register']) }}</h3>

    @php
        $vendors = $builder->vendors()->appends($filters->toQueryString());
    @endphp

    @if ($vendors->isEmpty())
        @if ($vendors->currentPage() > $vendors->lastPage() && $vendors->total() > 0)
            <div class="py-16">
                <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                <p class="mt-4">
                    <a href="{{ $vendors->url($vendors->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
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
        <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Vendor list' : 'Daftar vendor' }}">
            <thead>
                <tr class="border-b border-hairline">
                    <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">ID</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis Layanan' }}</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Address' : 'Alamat' }}</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Contact' : 'Kontak' }}</th>
                    <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vendors as $vendor)
                    <tr class="border-b border-hairline">
                        <td class="py-3 pr-4 text-right text-[13px] tabular-nums">{{ $vendor->id }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $vendor->nama_vendor }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $vendor->jenis_vendor }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $vendor->alamat }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $vendor->kontak }}</td>
                        <td class="py-3 text-[13px]">
                            {{-- The chip always carries its text: colour is
                                 never the only signal. --}}
                            <span @class([
                                'border border-hairline px-2 py-1',
                                $vendor->status_vendor->tone(),
                            ])>{{ tval($vendor->status_vendor->label()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <x-pagination :paginator="$vendors" />
    @endif
</section>

<section class="mt-12" aria-label="{{ $copy['cooperation']['id'] }} / {{ $copy['cooperation']['en'] }}">
    <h3 class="text-lg font-medium">{{ tval($copy['cooperation']) }}</h3>

    {{-- The source of the block, in one line: the status and the variance
         below are the approved ones, not the live ones. --}}
    <p class="mt-2 text-base text-ink-70">{{ tval($copy['cooperation_note']) }}</p>

    @php
        // The relations paginate on their own parameter: the register and the
        // cooperation block share the screen, and a shared page name would
        // move both at once.
        $relations = $builder->relations()->appends($filters->toQueryString());
    @endphp

    @if ($relations->isEmpty())
        @if ($relations->currentPage() > $relations->lastPage() && $relations->total() > 0)
            <div class="py-16">
                <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                <p class="mt-4">
                    <a href="{{ $relations->url($relations->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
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
        <table class="mt-8 w-full border-collapse text-left" aria-label="{{ $locale === 'en' ? 'Event vendor relations' : 'Relasi vendor event' }}">
            <thead>
                <tr class="border-b border-hairline">
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Vendor</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis Layanan' }}</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Event</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Need' : 'Kebutuhan' }}</th>
                    <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">Status</th>
                    <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">Selisih / Variance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($relations as $relation)
                    @php
                        // The frozen row: the approved names and the approved
                        // status, with the live status beside it when the two
                        // differ.
                        $frozen = $builder->relation($relation);
                    @endphp
                    <tr class="border-b border-hairline">
                        <td class="py-3 pr-4 text-[13px]">{{ $frozen['vendor'] }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $frozen['jenis'] }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $frozen['event'] }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $frozen['kebutuhan'] }}</td>
                        <td class="py-3 pr-4 text-[13px]">
                            {{-- The chip always carries its text: colour is
                                 never the only signal. --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class([
                                    'border border-hairline px-2 py-1',
                                    $frozen['status']->tone(),
                                ])>{{ tval($frozen['status']->label()) }}</span>

                                @if ($frozen['nonaktif'])
                                    {{-- A relation deactivated after the
                                         approval keeps its frozen chip and
                                         says so. --}}
                                    <span class="border border-hairline px-2 py-1 text-ink-70">{{ tval($copy['deactivated']) }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 text-[13px]">
                            @if ($frozen['live_status'] !== null)
                                {{-- The variance of a status: the live status
                                     follows the frozen one in the rust tone,
                                     so the change is never colour alone. --}}
                                <span class="text-rust">{{ tval($frozen['status']->label()) }} → {{ tval($frozen['live_status']->label()) }}</span>
                            @else
                                <span>—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <x-pagination :paginator="$relations" />
    @endif
</section>
