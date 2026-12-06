{{-- The vendor report's print body: the register of the vendors, then the
     relations that say which vendor was used on which event.

     Both blocks carry the whole filtered set: a sheet that carried one page
     of a block would say less than the screen does
     (concept/pages/reports.md:63-67). --}}

@php
    $vendors = $builder->vendorsQuery()->get();
    $relations = $builder->relationsQuery()->get();
@endphp

<section>
    <h2>Pendaftaran vendor</h2>
    <p class="subtitle">Vendor register</p>
    <p class="meta">{{ count($vendors) }} baris</p>
    <p class="meta">{{ count($vendors) }} rows</p>

    @if ($vendors->isEmpty())
        <p class="note">Tidak ada data pada filter ini.</p>
        <p class="note">No data for this filter.</p>
    @else
        <table aria-label="{{ app()->getLocale() === 'en' ? 'Vendor summary' : 'Ringkasan vendor' }}">
            <thead>
                <tr>
                    <th scope="col" class="num">ID</th>
                    <th scope="col">Nama</th>
                    <th scope="col">Jenis Layanan</th>
                    <th scope="col">Alamat</th>
                    <th scope="col">Kontak</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vendors as $vendor)
                    <tr>
                        <td class="num">{{ $vendor->id }}</td>
                        <td>{{ $vendor->nama_vendor }}</td>
                        <td>{{ $vendor->jenis_vendor }}</td>
                        <td>{{ $vendor->alamat }}</td>
                        <td>{{ $vendor->kontak }}</td>
                        <td>
                            {{-- The chip always carries its text: colour is
                                 never the only signal. --}}
                            <span @class(['chip', $vendor->status_vendor->tone()])>{{ tval($vendor->status_vendor->label()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section>
    <h2>Relasi vendor dan event</h2>
    <p class="subtitle">Vendor and event relations</p>
    <p class="meta">{{ count($relations) }} baris</p>
    <p class="meta">{{ count($relations) }} rows</p>

    @if ($relations->isEmpty())
        <p class="note">Tidak ada data pada filter ini.</p>
        <p class="note">No data for this filter.</p>
    @else
        <table aria-label="{{ app()->getLocale() === 'en' ? 'Vendor relations' : 'Hubungan vendor' }}">
            <thead>
                <tr>
                    <th scope="col">Vendor</th>
                    <th scope="col">Jenis Layanan</th>
                    <th scope="col">Event</th>
                    <th scope="col">Kebutuhan</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($relations as $relation)
                    <tr>
                        {{-- The relation names its vendor and its need even
                             after they were deactivated: the relation
                             resolves them through the scope that keeps the
                             name (concept/06-vendor-management.md:74). --}}
                        <td>{{ $relation->vendor->nama_vendor }}</td>
                        <td>{{ $relation->vendor->jenis_vendor }}</td>
                        <td>{{ $relation->event->nama_event }}</td>
                        <td>{{ $relation->need->nama_kebutuhan }}</td>
                        <td>
                            <span @class(['chip', $relation->status_vendor->tone()])>{{ tval($relation->status_vendor->label()) }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
