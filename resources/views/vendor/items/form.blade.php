{{-- The vendor's catalogue-item form (`/vendor/items/create|{item}/edit`).

     The form's field markup mirrors `vendor/show.blade.php`: hairline borders,
     no rounded cards, a 13px small-caps label, a 44px control and the locked
     focus outline. The category picker is a select of the active tabs plus a
     text input for a brand-new name; the package repeater is one row by
     default and clones a template for more. --}}
@php
    $selectedJenis = old('jenis', $item?->jenis?->value ?? \App\Enums\CatalogItemType::Paket->value);
    $selectedKetersediaan = old('ketersediaan', $item?->ketersediaan?->value ?? \App\Enums\CatalogAvailability::Tersedia->value);
    $selectedCategory = old('category_id', $item?->category_id);
    $packageRows = old('packages');

    if (! is_array($packageRows)) {
        $packageRows = $item ? $item->packages->map(fn ($p) => ['tier' => $p->tier, 'harga' => $p->harga])->all() : [];
    }

    if ($packageRows === []) {
        $packageRows = [['tier' => '', 'harga' => '']];
    }

    $isPaket = $selectedJenis === \App\Enums\CatalogItemType::Paket->value;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($item === null ? $copy['formCreateTitle'] : $copy['formEditTitle']) }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ tval(['id' => 'Lewati ke konten', 'en' => 'Skip to content']) }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($item === null ? $copy['formCreateTitle'] : $copy['formEditTitle']) }}</h1>
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mt-8">
                @csrf

                <div>
                    <label for="nama" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldNama']) }}</label>
                    <input
                        id="nama"
                        type="text"
                        name="nama"
                        aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                        aria-describedby="nama-error"
                        value="{{ old('nama', $item?->nama) }}"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('nama'))
                        @foreach ($errors->get('nama') as $message)
                            <p @if ($loop->first) id="nama-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="deskripsi" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldDeskripsi']) }}</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('deskripsi', $item?->deskripsi) }}</textarea>
                    @if ($errors->has('deskripsi'))
                        @foreach ($errors->get('deskripsi') as $message)
                            <p @if ($loop->first) id="deskripsi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="gambar" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['uploadImage']) }}</label>
                    <p class="mt-1 text-sm text-ink-70">{{ tval($copy['uploadImageHint']) }}</p>
                    <figure class="mt-2 relative flex h-40 w-full max-w-sm items-center justify-center overflow-hidden border border-hairline bg-paper">
                        @if ($item?->media)
                            <img
                                id="vendor-item-media-preview"
                                src="{{ $item->media->url() }}"
                                alt="{{ $item->media->alt_text }}"
                                loading="lazy"
                                decoding="async"
                                class="absolute inset-0 h-full w-full object-cover"
                            />
                            <span id="vendor-item-media-empty" class="hidden px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval(['id' => 'Belum ada foto dipilih', 'en' => 'No photo selected']) }}</span>
                        @else
                            <span id="vendor-item-media-empty" class="px-4 text-center text-[13px] uppercase tracking-[0.14em] text-ink-70">{{ tval(['id' => 'Belum ada foto dipilih', 'en' => 'No photo selected']) }}</span>
                        @endif
                    </figure>
                    <p id="vendor-item-media-meta" class="mt-1 text-sm text-ink-70"></p>
                    <div class="mt-2 border border-dashed border-hairline p-4">
                        <input
                            id="gambar"
                            type="file"
                            name="gambar"
                            accept="image/jpeg,image/png,image/webp"
                            aria-describedby="gambar-error"
                            class="block w-full text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink file:mr-3 file:min-h-[44px] file:border file:border-ink file:bg-transparent file:px-3 file:py-2 file:text-[13px] file:uppercase file:tracking-[0.14em]"
                        />
                    </div>
                    @if ($errors->has('gambar'))
                        @foreach ($errors->get('gambar') as $message)
                            <p @if ($loop->first) id="gambar-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="kapasitas" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldKapasitas']) }}</label>
                    <input
                        id="kapasitas"
                        type="text"
                        name="kapasitas"
                        value="{{ old('kapasitas', $item?->kapasitas) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('kapasitas'))
                        @foreach ($errors->get('kapasitas') as $message)
                            <p @if ($loop->first) id="kapasitas-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldJenis']) }}</label>
                    <select
                        id="jenis"
                        name="jenis"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach (\App\Enums\CatalogItemType::cases() as $case)
                            <option value="{{ $case->value }}" @selected($selectedJenis === $case->value)>{{ tval($case->label()) }}</option>
                        @endforeach
                    </select>
                    @if ($errors->has('jenis'))
                        @foreach ($errors->get('jenis') as $message)
                            <p @if ($loop->first) id="jenis-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4" id="harga-field" @if ($isPaket) hidden @endif>
                    <label for="harga" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldHarga']) }}</label>
                    <input
                        id="harga"
                        type="number"
                        name="harga"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        aria-invalid="{{ $errors->has('harga') ? 'true' : 'false' }}"
                        aria-describedby="harga-error harga-hint"
                        value="{{ old('harga', $item?->harga) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base tabular-nums focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    <p id="harga-hint" class="mt-1 text-sm text-ink-70">{{ tval($copy['fieldHargaHint']) }}</p>
                    @if ($errors->has('harga'))
                        @foreach ($errors->get('harga') as $message)
                            <p @if ($loop->first) id="harga-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4" id="paket-field" @if (! $isPaket) hidden @endif>
                    <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldPackages']) }}</span>
                    <p class="mt-1 text-sm text-ink-70">{{ tval($copy['fieldPackagesHint']) }}</p>

                    <div id="paket-rows" class="mt-2 border border-hairline">
                        @foreach ($packageRows as $i => $row)
                            <div data-package-row class="flex flex-wrap items-end gap-3 border-b border-hairline px-3 py-3 last:border-b-0">
                                <div class="flex-1">
                                    <label for="tier-{{ $i }}" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldTier']) }}</label>
                                    <input
                                        id="tier-{{ $i }}"
                                        type="text"
                                        name="packages[{{ $i }}][tier]"
                                        value="{{ is_array($row) ? ($row['tier'] ?? '') : '' }}"
                                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    />
                                    @if ($errors->has("packages.$i.tier"))
                                        @foreach ($errors->get("packages.$i.tier") as $message)
                                            <p @if ($loop->first) id="packages-{{ $i }}-tier-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                        @endforeach
                                    @endif
                                </div>

                                <div class="flex-1">
                                    <label for="harga-paket-{{ $i }}" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldPackagePrice']) }}</label>
                                    <input
                                        id="harga-paket-{{ $i }}"
                                        type="number"
                                        name="packages[{{ $i }}][harga]"
                                        min="0"
                                        step="1"
                                        inputmode="numeric"
                                        value="{{ is_array($row) ? ($row['harga'] ?? '') : '' }}"
                                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base tabular-nums focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                    />
                                    @if ($errors->has("packages.$i.harga"))
                                        @foreach ($errors->get("packages.$i.harga") as $message)
                                            <p @if ($loop->first) id="packages-{{ $i }}-harga-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                                        @endforeach
                                    @endif
                                </div>

                                <button
                                    type="button"
                                    data-package-remove
                                    class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                >
                                    {{ tval($copy['removePackageRow']) }}
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <button
                        type="button"
                        id="paket-add"
                        class="mt-3 inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['addPackageRow']) }}
                    </button>

                    @if ($errors->has('packages'))
                        @foreach ($errors->get('packages') as $message)
                            <p class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="ketersediaan" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldKetersediaan']) }}</label>
                    <select
                        id="ketersediaan"
                        name="ketersediaan"
                        required
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach (\App\Enums\CatalogAvailability::cases() as $case)
                            <option value="{{ $case->value }}" @selected($selectedKetersediaan === $case->value)>{{ tval($case->label()) }}</option>
                        @endforeach
                    </select>
                    @if ($errors->has('ketersediaan'))
                        @foreach ($errors->get('ketersediaan') as $message)
                            <p @if ($loop->first) id="ketersediaan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="category_id" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldCategory']) }}</label>
                    <select
                        id="category_id"
                        name="category_id"
                        aria-describedby="category_id-error"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ tval($copy['optionUnfiled']) }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>{{ tval($category->label()) }}</option>
                        @endforeach
                    </select>
                    @if ($errors->has('category_id'))
                        @foreach ($errors->get('category_id') as $message)
                            <p @if ($loop->first) id="category_id-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="new_category" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldNewCategory']) }}</label>
                    <input
                        id="new_category"
                        type="text"
                        name="new_category"
                        aria-describedby="new_category-error"
                        value="{{ old('new_category') }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    <p class="mt-1 text-sm text-ink-70">{{ tval($copy['fieldNewCategoryHint']) }}</p>
                    @if ($errors->has('new_category'))
                        @foreach ($errors->get('new_category') as $message)
                            <p @if ($loop->first) id="new_category-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['save']) }}
                    </button>

                    <a
                        href="{{ $cancelRoute }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['cancel']) }}
                    </a>
                </div>
            </form>
        </main>

        {{-- The repeater's one empty row, cloned by the button above. A plain
             template keeps the screen a no-build page: one row exists by
             default, and the visitor adds as many as the item has sizes. --}}
        <template id="paket-row-template">
            <div data-package-row class="flex flex-wrap items-end gap-3 border-b border-hairline px-3 py-3 last:border-b-0">
                <div class="flex-1">
                    <label class="block text-[13px] uppercase tracking-[0.14em]" for="tier-__INDEX__">{{ tval($copy['fieldTier']) }}</label>
                    <input id="tier-__INDEX__" type="text" name="packages[__INDEX__][tier]" class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink" />
                </div>
                <div class="flex-1">
                    <label class="block text-[13px] uppercase tracking-[0.14em]" for="harga-paket-__INDEX__">{{ tval($copy['fieldPackagePrice']) }}</label>
                    <input id="harga-paket-__INDEX__" type="number" min="0" step="1" inputmode="numeric" name="packages[__INDEX__][harga]" class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base tabular-nums focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink" />
                </div>
                <button type="button" data-package-remove class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">{{ tval($copy['removePackageRow']) }}</button>
            </div>
        </template>

        <script>
            // The type decides which half of the form is live: a package item
            // prices through its rows, a single item through one amount.
            (function () {
                const jenis = document.getElementById('jenis');
                const hargaField = document.getElementById('harga-field');
                const paketField = document.getElementById('paket-field');

                function syncJenis() {
                    const isPaket = jenis && jenis.value === 'paket';
                    if (hargaField) hargaField.hidden = isPaket;
                    if (paketField) paketField.hidden = !isPaket;
                }

                if (jenis) {
                    jenis.addEventListener('change', syncJenis);
                    syncJenis();
                }

                const template = document.getElementById('paket-row-template');
                const rows = document.getElementById('paket-rows');
                const add = document.getElementById('paket-add');

                if (add && template && rows) {
                    add.addEventListener('click', function () {
                        const index = rows.querySelectorAll('[data-package-row]').length;
                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(index)).trim();
                        rows.appendChild(wrapper.firstElementChild);
                        // Land focus in the new row's first field so a keyboard
                        // user is not left where they were.
                        const firstInput = wrapper.querySelector('input');
                        if (firstInput) firstInput.focus();
                    });
                }

                if (rows) {
                    rows.addEventListener('click', function (event) {
                        const button = event.target.closest('[data-package-remove]');
                        if (!button) return;
                        if (rows.querySelectorAll('[data-package-row]').length <= 1) return;
                        button.closest('[data-package-row]').remove();
                    });
                }

                // The save POST: disable the submit button while the request is
                // in flight so a double-click cannot file two items.
                const form = document.querySelector('form[method="POST"]');
                if (form) {
                    form.addEventListener('submit', function () {
                        const submit = form.querySelector('button[type="submit"]');
                        if (submit) {
                            submit.disabled = true;
                            submit.setAttribute('aria-busy', 'true');
                        }
                    });
                }
                var imgInput = document.getElementById('gambar');
                var imgEmpty = document.getElementById('vendor-item-media-empty');
                var imgMeta = document.getElementById('vendor-item-media-meta');
                var imgFig = imgEmpty ? imgEmpty.parentNode : null;
                var imgEl = document.getElementById('vendor-item-media-preview');
                if (imgInput && imgFig) {
                    imgInput.addEventListener('change', function () {
                        var file = imgInput.files && imgInput.files[0];
                        if (!file) return;
                        var url = URL.createObjectURL(file);
                        if (!imgEl) {
                            imgEl = document.createElement('img');
                            imgEl.id = 'vendor-item-media-preview';
                            imgEl.className = 'absolute inset-0 h-full w-full object-cover';
                            imgFig.appendChild(imgEl);
                        }
                        imgEl.src = url;
                        imgEl.alt = file.name;
                        imgEl.classList.remove('hidden');
                        if (imgEmpty) imgEmpty.classList.add('hidden');
                        if (imgMeta) imgMeta.textContent = file.name + ' (' + (file.size / 1048576).toFixed(2) + ' MB)';
                    });
                }
            })();
        </script>
    </body>
</html>
