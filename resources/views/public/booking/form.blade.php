@extends('public.layout')

@section('content')
    {{-- The booking form (concept/pages/booking.md:16-26). One column, 640px
         at most, small-caps labels above the fields, and 1px underlines
         instead of boxes (concept/11-ui-visual-direction.md:233). --}}
    <section class="mx-auto w-full max-w-[640px] px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>

        <form method="POST" action="{{ route('booking.store') }}" class="mt-10">
            @csrf

            <div>
                <label for="jenis_acara" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.jenis_acara']) }}
                </label>
                <select
                    id="jenis_acara"
                    name="jenis_acara"
                    aria-invalid="{{ $errors->has('jenis_acara') ? 'true' : 'false' }}"
                    aria-describedby="jenis_acara-error"
                    required
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                >
                    <option value="">—</option>
                    @foreach ($jenisAcara as $jenis)
                        <option value="{{ $jenis->value }}" @selected((string) old('jenis_acara') === $jenis->value)>{{ tval($jenis->label()) }}</option>
                    @endforeach
                </select>

                @if ($errors->has('jenis_acara'))
                    @foreach ($errors->get('jenis_acara') as $message)
                        <p @if ($loop->first) id="jenis_acara-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['jenis_acara'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            <div class="mt-8">
                <label for="tanggal_acara" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.tanggal_acara']) }}
                </label>
                <input
                    id="tanggal_acara"
                    type="date"
                    name="tanggal_acara"
                    aria-invalid="{{ $errors->has('tanggal_acara') ? 'true' : 'false' }}"
                    aria-describedby="tanggal_acara-error"
                    value="{{ old('tanggal_acara') }}"
                    required
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                />

                @if ($errors->has('tanggal_acara'))
                    @foreach ($errors->get('tanggal_acara') as $message)
                        <p @if ($loop->first) id="tanggal_acara-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['tanggal_acara'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            <div class="mt-8">
                <label for="lokasi" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.lokasi']) }}
                </label>
                <input
                    id="lokasi"
                    type="text"
                    name="lokasi"
                    aria-invalid="{{ $errors->has('lokasi') ? 'true' : 'false' }}"
                    aria-describedby="lokasi-error"
                    value="{{ old('lokasi') }}"
                    required
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                />

                @if ($errors->has('lokasi'))
                    @foreach ($errors->get('lokasi') as $message)
                        <p @if ($loop->first) id="lokasi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['lokasi'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            {{-- The checklist (concept/pages/booking.md:22-23): hairline rows,
                 not coloured cards, one line per tier of an approved item.
                 It is one choice set, so its heading is the `legend`: a `<p>`
                 beside the inputs names nothing for assistive technology. --}}
            <fieldset class="mt-10">
                <legend class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.items']) }}
                </legend>

                @if ($packages->isEmpty() && $singles->isEmpty())
                    <p class="mt-4 text-base text-ink-70">
                        {{ tval($english['items.empty']) }}
                    </p>
                @else
                    <ul class="mt-4 border-t border-hairline">
                        @foreach ($packages as $package)
                            <li class="border-b border-hairline py-3">
                                <label for="item-{{ $package->id }}" class="flex items-baseline justify-between gap-4">
                                    <span class="flex items-baseline gap-3">
                                        <input
                                            id="item-{{ $package->id }}"
                                            type="checkbox"
                                            name="items[]"
                                            aria-invalid="{{ $errors->has('items.*') ? 'true' : 'false' }}"
                                            aria-describedby="items-error"
                                            value="{{ $package->id }}"
                                            @checked($selected->has($package->id))
                                            class="h-4 w-4 rounded-[2px] border-hairline accent-ink"
                                        />
                                        <span class="text-base">{{ $package->item->nama }} — {{ $package->tier }}</span>
                                    </span>
                                    <span class="text-base tabular-nums">{{ $rupiah($package->harga) }}</span>
                                </label>

                                @if ($package->item->deskripsi)
                                    <p class="mt-1 pl-7 text-sm text-ink-70">{{ $package->item->deskripsi }}</p>
                                @endif
                            </li>
                        @endforeach

                        {{-- A single item is one line with its own quantity: an
                             a la carte line names the item itself and posts
                             the number beside it. --}}
                        @foreach ($singles as $item)
                            <li class="border-b border-hairline py-3">
                                <div class="flex items-baseline justify-between gap-4">
                                    <label for="satuan-{{ $item->id }}" class="flex items-baseline gap-3">
                                        <input
                                            id="satuan-{{ $item->id }}"
                                            type="checkbox"
                                            name="satuan[]"
                                            aria-invalid="{{ $errors->has('satuan.*') ? 'true' : 'false' }}"
                                            aria-describedby="satuan-error"
                                            value="{{ $item->id }}"
                                            @checked($selectedSingles->has($item->id))
                                            class="h-4 w-4 rounded-[2px] border-hairline accent-ink"
                                        />
                                        <span class="text-base">{{ $item->nama }}</span>
                                    </label>
                                    <span class="text-base tabular-nums">{{ $rupiah($item->harga) }}</span>
                                </div>

                                @if ($item->deskripsi)
                                    <p class="mt-1 pl-7 text-sm text-ink-70">{{ $item->deskripsi }}</p>
                                @endif

                                <div class="mt-2 flex items-baseline gap-3 pl-7">
                                    <label for="jumlah-{{ $item->id }}" class="text-[13px] uppercase tracking-[0.14em]">
                                        {{ tval($english['field.jumlah']) }}
                                    </label>
                                    <input
                                        id="jumlah-{{ $item->id }}"
                                        type="number"
                                        name="jumlah[{{ $item->id }}]"
                                        min="1"
                                        max="999"
                                        step="1"
                                        inputmode="numeric"
                                        aria-invalid="{{ $errors->has('jumlah.'.$item->id) ? 'true' : 'false' }}"
                                        aria-describedby="jumlah-error"
                                        value="{{ old('jumlah.'.$item->id, 1) }}"
                                        class="w-20 border-b border-hairline bg-transparent px-0 py-1 text-base tabular-nums focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                                    />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- The checklist's failures land on the item they guard
                     (`items.0`, `satuan.0`), and a quantity's on the number it
                     guards (`jumlah.0`). Each group is read by its root, so it
                     names its own error anchor once. --}}
                @php
                    $lineErrors = ['items' => [], 'satuan' => [], 'jumlah' => []];
                    $lineEnglish = ['items' => [], 'satuan' => [], 'jumlah' => []];

                    foreach ($errors->getBag('default')->getMessages() as $field => $messages) {
                        $root = explode('.', $field)[0];

                        if (array_key_exists($root, $lineErrors)) {
                            $lineErrors[$root] = [...$lineErrors[$root], ...$messages];
                        }
                    }

                    foreach ($englishErrors as $field => $lines) {
                        $root = explode('.', $field)[0];

                        if (array_key_exists($root, $lineEnglish)) {
                            $lineEnglish[$root] = [...$lineEnglish[$root], ...$lines];
                        }
                    }
                @endphp

                @foreach ($lineErrors as $root => $messages)
                    @foreach ($messages as $message)
                        <p @if ($loop->first) id="{{ $root }}-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($lineEnglish[$root] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endforeach
            </fieldset>

            <div class="mt-8">
                <label for="keterangan" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.keterangan']) }}
                </label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}"
                    aria-describedby="keterangan-error"
                    rows="4"
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                >{{ old('keterangan') }}</textarea>

                @if ($errors->has('keterangan'))
                    @foreach ($errors->get('keterangan') as $message)
                        <p @if ($loop->first) id="keterangan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['keterangan'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            {{-- The account's own details, as text: a read-only input posts,
                 and a posted value is a value a crafted request can change. --}}
            <div class="mt-10 border-t border-hairline pt-6">
                <p class="text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['contact.email']) }}
                </p>
                <p class="mt-2 text-[17px]">{{ $email }}</p>

                <p class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['contact.telepon']) }}
                </p>
                <p class="mt-2 text-[17px]">{{ $telepon }}</p>

                <p class="mt-4 text-base text-ink-70">
                    {{ tval($english['contact']) }}
                </p>
            </div>

            {{-- The summary: the chosen lines and their sum, the figures in a
                 right-hand column (concept/pages/booking.md:57). It follows
                 the fields, so the screen reads top to bottom as the
                 specification's own order does. --}}
            <div class="mt-10 border-t border-hairline pt-6">
                <p class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['summary']) }}
                </p>

                @if ($selected->isEmpty() && $selectedSingles->isEmpty())
                    <p class="mt-4 text-base text-ink-70">
                        {{ tval($english['summary.empty']) }}
                    </p>
                @else
                    <ul class="mt-4">
                        @foreach ($selected as $package)
                            <li class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                                <span class="text-base">{{ $package->item->nama }} — {{ $package->tier }}</span>
                                <span class="text-base tabular-nums">{{ $rupiah($package->harga) }}</span>
                            </li>
                        @endforeach

                        @foreach ($selectedSingles as $item)
                            @php $qty = $quantities[$item->id] ?? 1; @endphp
                            <li class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                                <span class="text-base">
                                    {{ $item->nama }}@if ($qty > 1)<span class="text-ink-70"> × {{ $qty }}</span>@endif
                                </span>
                                <span class="text-base tabular-nums">{{ $rupiah($item->harga * $qty) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <p class="flex items-baseline justify-between gap-4 border-t-2 border-ink pt-2">
                        <span class="text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($english['summary.total']) }}
                        </span>
                        <span class="text-[17px] tabular-nums">{{ $rupiah($estimate) }}</span>
                    </p>
                @endif
            </div>

            <x-button type="submit" variant="primary" class="mt-10">
                {{ tval($english['submit']) }}
            </x-button>
        </form>
    </section>
@endsection
