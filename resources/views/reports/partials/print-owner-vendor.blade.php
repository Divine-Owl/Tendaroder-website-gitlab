{{-- The Owner's vendor report's print body: the live register, then the
     frozen cooperation block with its variance column.

     Two readings, because the two facts are frozen differently: a contact
     number does not need freezing, a cooperation decision does
     (concept/06-vendor-management.md:56-70). --}}

@php
    $vendors = $builder->register()->vendorsQuery()->get();
    $relations = $builder->frozenRelations();
@endphp

<section>
    <h2>{{ $copy['register']['id'] }}</h2>
    <p class="subtitle">{{ $copy['register']['en'] }}</p>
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
    <h2>{{ $copy['cooperation']['id'] }}</h2>
    <p class="subtitle">{{ $copy['cooperation']['en'] }}</p>

    {{-- The source of the block, in one line: the status and the variance
         below are the approved ones, not the live ones. --}}
    <p class="note">{{ $copy['cooperation_note']['id'] }}</p>
    <p class="note">{{ $copy['cooperation_note']['en'] }}</p>

    <p class="meta">{{ count($relations) }} baris</p>
    <p class="meta">{{ count($relations) }} rows</p>

    @if ($relations === [])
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
                    <th scope="col" class="num">Selisih / Variance</th>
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
                    <tr>
                        <td>{{ $frozen['vendor'] }}</td>
                        <td>{{ $frozen['jenis'] }}</td>
                        <td>{{ $frozen['event'] }}</td>
                        <td>{{ $frozen['kebutuhan'] }}</td>
                        <td>
                            <span @class(['chip', $frozen['status']->tone()])>{{ tval($frozen['status']->label()) }}</span>

                            @if ($frozen['nonaktif'])
                                {{-- A relation deactivated after the approval
                                     keeps its frozen chip and says so. --}}
                                <span class="chip text-ink-70">{{ $copy['deactivated']['id'] }} / {{ $copy['deactivated']['en'] }}</span>
                            @endif
                        </td>
                        <td class="num">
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
    @endif
</section>
