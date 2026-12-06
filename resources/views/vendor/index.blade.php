<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Vendor list' : 'Daftar Vendor' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            Lewati ke konten / Skip to content
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-5xl">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Vendor list' : 'Daftar Vendor' }}</h1>
                </div>

                @if ($canWrite)
                    <a href="{{ route('vendors.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Add vendor' : 'Tambah Vendor' }}
                    </a>
                @endif
            </header>

            @include('partials.crumbs', [
                'items' => [
                    [
                        'label' => ['id' => 'Beranda', 'en' => 'Home'],
                        // The link follows the dashboard's gate: only Staff and
                        // Manager may open it (Owner's read-only register has
                        // its own home, and the crawl asserts every rendered
                        // link answers <400).
                        'route' => in_array(auth()->user()?->role()->value, ['staff', 'manager'], true) ? 'dashboard' : null,
                    ],
                    ['label' => ['id' => 'Vendor', 'en' => 'Vendors']],
                ],
            ])

            {{-- The whole register is one GET form: the search and the filter
                 are the list's state, so they live in the URL and survive a
                 page change as well as a reload. --}}
            <form class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <div class="min-w-64 flex-1">
                    <label for="q" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Search' : 'Cari' }}</label>
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="min-w-56">
                    <label for="status" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor status' : 'Status' }}</label>
                    <select
                        id="status"
                        name="status"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{-- One empty option carries both languages: the house
                             pairs every Indonesian term with its English
                             counterpart. --}}
                        <option value="">Semua status / All statuses</option>
                        @foreach (\App\Enums\VendorStatus::cases() as $option)
                            <option value="{{ $option->value }}" @selected($status === $option)>{{ tval($option->label()) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    {{-- Back to the unfiltered register: the vendor list is the
                         only route this screen may link to. --}}
                    <a href="{{ route('vendors.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        Reset
                    </a>
                </div>
            </form>

            @if ($vendors->isEmpty())
                @if ($vendors->currentPage() > $vendors->lastPage() && $vendors->total() > 0)
                    {{-- Laravel does not clamp `?page=`: a page past the last
                         yields an empty page although the register still holds
                         vendors. Saying "no vendors" there would be a lie, so
                         the screen names the real condition. --}}
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'This page does not exist.' : 'Halaman ini tidak ada.' }}</p>
                        <p class="mt-4">
                            <a href="{{ $vendors->url($vendors->lastPage()) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Halaman terakhir / Last page
                            </a>
                        </p>
                    </div>
                @elseif ($search === '' && $status === null)
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No vendors yet.' : 'Belum ada vendor.' }}</p>
                        @if ($canWrite)
                            <p class="mt-4">
                                <a href="{{ route('vendors.create') }}" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                    {{ $locale === 'en' ? 'Add vendor' : 'Tambah Vendor' }}
                                </a>
                            </p>
                        @endif
                    </div>
                @else
                    <div class="py-16">
                        <p class="text-base text-ink-70">{{ $locale === 'en' ? 'No vendors match your search.' : 'Tidak ada vendor yang cocok.' }}</p>
                        <p class="mt-4">
                            <a href="{{ route('vendors.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                                Reset
                            </a>
                        </p>
                    </div>
                @endif
            @else
                @php
                    $vendorHead = [
                        ['label' => 'ID', 'align' => 'right'],
                        ['label' => $locale === 'en' ? 'Name' : 'Nama'],
                        ['label' => $locale === 'en' ? 'Service type' : 'Jenis Layanan'],
                        ['label' => $locale === 'en' ? 'Address' : 'Alamat'],
                        ['label' => $locale === 'en' ? 'Contact' : 'Kontak', 'align' => 'right'],
                        ['label' => 'Status'],
                        ['label' => $locale === 'en' ? 'Action' : 'Aksi'],
                    ];

                    $vendorRows = $vendors->map(function ($vendor) use ($canWrite, $locale) {
                        return [
                            ['figure' => $vendor->id],
                            $vendor->nama_vendor,
                            $vendor->jenis_vendor,
                            // An empty address or contact is named, not rendered
                            // as blank space.
                            $vendor->alamat ?: '—',
                            ['figure' => $vendor->kontak ?: '—'],
                            // The chip always carries its text: colour is never
                            // the only signal.
                            ['html' => '<span class="border border-hairline px-2 py-1 '.e($vendor->status_vendor->tone() ?? '').'">'.e(tval($vendor->status_vendor->label())).'</span>'],
                            // Every row repeats the same action text, so each
                            // control names its own vendor (WCAG 2.4.4).
                            ['html' => '<div class="relative flex flex-wrap items-center gap-2">'
                                . '<a href="'.e(route('vendors.show', $vendor)).'" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-2 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'View' : 'Lihat').'<span class="sr-only"> — '.e($vendor->nama_vendor).'</span></a>'
                                . ($canWrite
                                    ? '<a href="'.e(route('vendors.edit', $vendor)).'" class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center px-2 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">'.e($locale === 'en' ? 'Edit' : 'Edit').'<span class="sr-only"> — '.e($vendor->nama_vendor).'</span></a>'
                                        . '<form method="POST" action="'.e(route('vendors.destroy', $vendor)).'">'
                                        . '<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
                                        . '<button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust">'.e($locale === 'en' ? 'Delete' : 'Hapus').'<span class="sr-only"> — '.e($vendor->nama_vendor).'</span></button>'
                                        . '</form>'
                                    : '')
                                . '</div>'],
                        ];
                    })->all();
                @endphp

                <x-table :head="$vendorHead" :rows="$vendorRows" class="mt-8" :aria-label="$locale === 'en' ? 'Vendor list' : 'Daftar vendor'" />

                <x-pagination :paginator="$vendors" />
            @endif
        </main>
    </body>
</html>
