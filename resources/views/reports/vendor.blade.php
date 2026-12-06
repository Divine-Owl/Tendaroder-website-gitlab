{{-- The vendor report's body (concept/08-reports-audit.md:48-56,
     concept/pages/reports.md:31-36): the register of the vendors, then the
     relations that say which vendor was used on which event. --}}

<section class="mt-8" aria-label="Pendaftaran vendor / Vendor register">
    <h3 class="text-lg font-medium">{{ $locale === 'en' ? 'Vendor register' : 'Pendaftaran vendor' }}</h3>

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

<section class="mt-12" aria-label="Relasi vendor dan event / Vendor and event relations">
    <h3 class="text-lg font-medium">{{ $locale === 'en' ? 'Vendor and event relations' : 'Relasi vendor dan event' }}</h3>

    @php
        // The relations paginate on their own parameter: one screen cannot
        // hold two paginators under one page name.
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
                    <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($relations as $relation)
                    <tr class="border-b border-hairline">
                        {{-- The relation names its vendor and its need even
                             after they were deactivated: the relation
                             resolves them through the scope that keeps the
                             name (concept/06-vendor-management.md:74). --}}
                        <td class="py-3 pr-4 text-[13px]">{{ $relation->vendor->nama_vendor }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $relation->vendor->jenis_vendor }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $relation->event->nama_event }}</td>
                        <td class="py-3 pr-4 text-[13px]">{{ $relation->need->nama_kebutuhan }}</td>
                        <td class="py-3 text-[13px]">
                            <span @class([
                                'border border-hairline px-2 py-1',
                                $relation->status_vendor->tone(),
                            ])>{{ tval($relation->status_vendor->label()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        <x-pagination :paginator="$relations" />
    @endif
</section>
