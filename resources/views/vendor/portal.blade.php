{{-- The vendor's own portal (`/vendor`).

     Operate mode: the vendor reads its assignments and answers each one. No
     decoration, no dashboards, no figures beyond the need itself — the page
     is a worklist. Every string comes from the controller's COPY map through
     `tval()`, so the page is bilingual without a second template. --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($copy['title']) }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-4xl">
            {{-- The review-mode banner: a Web Manager reads this page with a
                 representative vendor's redacted data, and says so first. --}}
            @if ($review)
                @include('partials.review-banner', ['banner' => $copy['reviewBanner']])
            @endif

            <header class="border-b border-hairline pb-6">
                <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    {{ $review ? tval(['id' => 'Web Manager', 'en' => 'Web Manager']) : tval(\App\Enums\Role::Vendor->label()) }}
                </p>
                <h1 class="mt-2 text-2xl font-medium">
                    {{ $review ? tval($copy['reviewTitle']) : tval($copy['title']) }}
                </h1>
                <p class="mt-3 max-w-2xl text-base text-ink-70">
                    {{ $review ? tval($copy['reviewLede']) : tval($copy['lede']) }}
                </p>

                {{-- The vendor's own catalogue items (owner decision
                     2026-11-09): the catalogue is vendor-owned, so the portal
                     carries the one link into the item register. --}}
                <p class="mt-4">
                    <a
                        href="{{ route('vendor.items.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval(['id' => 'Item katalog saya', 'en' => 'My catalogue items']) }}
                    </a>
                </p>
            </header>

            {{-- A short confirmation after an answer (owner decision
                 2026-11-09), keeping the triage session oriented. --}}
            @if (session('notice'))
                <div role="status" class="mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            {{-- The tab filter: the vendor's own answer, as a query filter
                 exactly like the catalogue's `?kategori=` (owner decision
                 2026-11-09). An unknown tab falls back to All. --}}
            <nav
                aria-label="{{ tval(['id' => 'Filter penugasan', 'en' => 'Assignment filter']) }}"
                class="mt-8 flex flex-wrap items-center gap-2"
            >
                <a
                    href="{{ route('vendor.dashboard', array_filter(['cari' => $cari])) }}"
                    @if ($tab === 'all') aria-current="page" @endif
                    @class([
                        'inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] vendor-tab',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                        $tab === 'all' ? 'bg-ink text-ivory' : '',
                    ])
                >{{ tval($copy['tabAll']) }}</a>

                <a
                    href="{{ route('vendor.dashboard', array_filter(['tab' => 'pending', 'cari' => $cari])) }}"
                    @if ($tab === 'pending') aria-current="page" @endif
                    @class([
                        'inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] vendor-tab',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                        $tab === 'pending' ? 'bg-ink text-ivory' : '',
                    ])
                >{{ tval($copy['tabPending']) }}</a>

                <a
                    href="{{ route('vendor.dashboard', array_filter(['tab' => 'available', 'cari' => $cari])) }}"
                    @if ($tab === 'available') aria-current="page" @endif
                    @class([
                        'inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] vendor-tab',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                        $tab === 'available' ? 'bg-ink text-ivory' : '',
                    ])
                >{{ tval($copy['tabAvailable']) }}</a>

                <a
                    href="{{ route('vendor.dashboard', array_filter(['tab' => 'unavailable', 'cari' => $cari])) }}"
                    @if ($tab === 'unavailable') aria-current="page" @endif
                    @class([
                        'inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] vendor-tab',
                        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                        $tab === 'unavailable' ? 'bg-ink text-ivory' : '',
                    ])
                >{{ tval($copy['tabUnavailable']) }}</a>
            </nav>

            {{-- The search bar, above the list. A plain GET form; the hidden
                 tab input keeps the active filter when a term is typed. --}}
            <form method="GET" action="{{ route('vendor.dashboard') }}" class="mt-8" role="search">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-auto sm:flex-1">
                        <label for="cari" class="block text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($copy['searchLabel']) }}
                        </label>
                        <input
                            id="cari"
                            name="cari"
                            type="search"
                            value="{{ $cari ?? '' }}"
                            placeholder="{{ tval($copy['searchPlaceholder']) }}"
                            class="mt-1 w-full min-h-[44px] border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                    </div>

                    @if ($tab !== 'all')
                        <input type="hidden" name="tab" value="{{ $tab }}">
                    @endif

                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['searchSubmit']) }}
                    </button>
                </div>
            </form>

            @if ($groups->isEmpty())
                @if (! empty($cari))
                    <p class="mt-8 text-base text-ink-70">{{ tval(['id' => 'Tidak ada hasil untuk pencarian.', 'en' => 'No results for your search.']) }}</p>
                @else
                    <p class="mt-8 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
                @endif
            @else
                @foreach ($groups as $group)
                    @php
                        $event = $group['event'];
                        $rows = $group['rows'];
                        $groupIsNew = $rows->contains(fn ($row) => in_array($row->id, $newIds, true));
                        $location = $event?->alamat ?? $event?->lokasi ?? null;
                        $locationLabel = $event?->alamat ? $copy['addressLabel'] : $copy['locationLabel'];
                    @endphp

                    <details class="mt-10 border-t border-hairline pt-6">
                        <summary class="cursor-pointer list-none">
                            <span class="flex flex-wrap items-start justify-between gap-3">
                                <h2 class="text-xl font-medium">
                                    {{ $event?->nama_event ?? tval($copy['noEvent']) }}
                                </h2>

                                <span class="flex flex-wrap items-center gap-3">
                                    @if ($groupIsNew)
                                        {{-- The new-assignment badge: one page load only,
                                             because the GET stamps `vendor_seen_at`. --}}
                                        <span class="border border-hairline px-2 py-1 text-[11px] uppercase tracking-[0.14em]">
                                            {{ tval($copy['baru']) }}
                                        </span>
                                    @endif

                                    <span class="flex items-center gap-1.5 text-[12px] uppercase tracking-[0.14em] text-ink-70">
                                        <svg class="vendor-caret h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 8 4 4 4-4"/></svg>
                                        {{ tval($copy['accordionDetail']) }}
                                    </span>
                                </span>
                            </span>

                            <span class="mt-3 flex flex-wrap gap-x-8 gap-y-2 text-[13px]">
                                <span class="flex gap-2">
                                    <span class="uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['dateLabel']) }}</span>
                                    <span class="tabular-nums">{{ $event?->tanggal_event?->format('Y-m-d') ?? '—' }}</span>
                                </span>

                                @if ($event?->jam_mulai)
                                    <span class="flex gap-2">
                                        <span class="uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['timeLabel']) }}</span>
                                        <span class="tabular-nums">{{ $event->jam_mulai }}</span>
                                    </span>
                                @endif

                                <span class="flex gap-2">
                                    <span class="uppercase tracking-[0.14em] text-ink-70">{{ tval($locationLabel) }}</span>
                                    <span class="tabular-nums">{{ $location ?? '—' }}</span>
                                </span>
                            </span>
                        </summary>

                        <div class="vendor-accordion-body mt-6">
                            @if ($event?->deskripsi)
                                <p class="text-base text-ink-70">{{ $event->deskripsi }}</p>
                            @endif

                            <ul class="mt-6">
                            @foreach ($rows as $row)
                                @php
                                    $isNew = in_array($row->id, $newIds, true);
                                    $answered = $row->konfirmasi ?? \App\Enums\KonfirmasiVendor::Menunggu;
                                @endphp

                                <li class="border-t border-hairline py-5">
                                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                                        <div>
                                            <p class="text-base">{{ $row->need?->nama_kebutuhan ?? '—' }}</p>
                                            <p class="mt-1 text-[13px] text-ink-70">
                                                {{ tval($copy['colQuantity']) }}: <span class="tabular-nums">{{ $row->need?->jumlah ?? '—' }}</span>
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($isNew)
                                                <span class="border border-hairline px-2 py-1 text-[11px] uppercase tracking-[0.14em]">
                                                    {{ tval($copy['baru']) }}
                                                </span>
                                            @endif

                                            {{-- The staff/owner decision: the row's own
                                                 status, untouched by the answer below. --}}
                                            <span @class(['border border-hairline px-2 py-1 text-[13px]', $row->status_vendor->tone()])>
                                                {{ tval($row->status_vendor->label()) }}
                                            </span>

                                            {{-- The vendor's own answer, beside it. --}}
                                            <span @class(['border border-hairline px-2 py-1 text-[13px]', $answered->tone()])>
                                                {{ tval($answered->label()) }}
                                            </span>
                                        </div>
                                    </div>

                                    @if ($row->catatan_vendor)
                                        <p class="mt-3 text-[13px] text-ink-70">
                                            {{ tval($copy['noteHeading']) }}: {{ $row->catatan_vendor }}
                                        </p>
                                    @endif

                                    @if ($row->dikonfirmasi_pada)
                                        <p class="mt-1 text-[13px] text-ink-70">
                                            {{ tval($copy['answeredAt']) }}:
                                            <span class="tabular-nums">{{ $row->dikonfirmasi_pada->format('Y-m-d H:i') }}</span>
                                        </p>
                                    @else
                                        <p class="mt-1 text-[13px] text-ink-70">{{ tval($copy['notAnswered']) }}</p>
                                    @endif

                                    {{-- The vendor's own answer: the two forms.
                                         In review mode they are not rendered at
                                         all — the Web Manager reads the screen,
                                         it never answers an assignment, and a
                                         hidden button would still be a button. --}}
                                    @unless ($review)
                                        <div class="mt-4 flex flex-wrap items-start gap-3">
                                            <form method="POST" action="{{ route('vendor.penugasan.konfirmasi', $row) }}">
                                                @csrf
                                                @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                                @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif
                                                <x-tooltip id="confirm-{{ $row->id }}" :hint="['id' => 'Konfirmasi ketersediaan Anda', 'en' => 'Confirm your availability']">
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink hover:bg-ink hover:text-ivory"
                                                    >
                                                        {{ tval($copy['confirm']) }}<span class="sr-only"> — {{ $row->need?->nama_kebutuhan }}</span>
                                                    </button>
                                                </x-tooltip>
                                            </form>

                                            <form method="POST" action="{{ route('vendor.penugasan.tolak', $row) }}" class="w-full sm:w-auto sm:flex-1">
                                                @csrf
                                                @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                                @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif

                                                <label for="catatan-{{ $row->id }}" class="block text-[13px] uppercase tracking-[0.14em]">
                                                    {{ tval($copy['noteLabel']) }}
                                                </label>
                                                <textarea
                                                    id="catatan-{{ $row->id }}"
                                                    name="catatan_vendor"
                                                    rows="2"
                                                    maxlength="500"
                                                    required
                                                    aria-invalid="{{ $errors->has('catatan_vendor') ? 'true' : 'false' }}"
                                                    placeholder="{{ tval($copy['notePlaceholder']) }}"
                                                    class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                >{{ $errors->has('catatan_vendor') && (string) old('catatan_vendor') !== '' ? old('catatan_vendor') : '' }}</textarea>

                                                <x-tooltip id="decline-{{ $row->id }}" :hint="['id' => 'Tolak penugasan dengan alasan', 'en' => 'Decline the assignment with a reason']">
                                                    <button
                                                        type="submit"
                                                        class="mt-2 inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust hover:bg-rust hover:text-ivory"
                                                    >
                                                        {{ tval($copy['decline']) }}<span class="sr-only"> — {{ $row->need?->nama_kebutuhan }}</span>
                                                    </button>
                                                </x-tooltip>
                                            </form>
                                        </div>
                                    @endunless
                                </li>
                            @endforeach
                            </ul>
                        </div>
                    </details>
                @endforeach
            @endif

            {{-- The decline's two failures, Indonesian first, English beneath:
                 the copy map carries both, so no view ever shows one language. --}}
            @if ($errors->has('catatan_vendor'))
                <div class="mt-8 border border-rust px-4 py-3">
                    <p class="text-sm text-rust">{{ $errors->first('catatan_vendor') }}</p>
                    <p class="mt-1 text-sm text-rust">{{ $copy['noteError']['en'] }}</p>
                </div>
            @endif
        </main>

        {{-- Scoped motion and the double-submit guard for the vendor portal.
             The tab fill, the caret and the accordion reveal are defined here so
             the motion obeys prefers-reduced-motion; the guard keeps a triage
             answer from posting twice. --}}
        <style>
            .vendor-tab {
                transition:
                    color 150ms ease-out,
                    background-color 150ms ease-out,
                    border-color 150ms ease-out;
            }

            .vendor-caret {
                display: inline-flex;
                align-items: center;
                transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            details[open] .vendor-caret {
                transform: rotate(180deg);
            }

            .vendor-accordion-body {
                overflow: hidden;
            }

            details[open] .vendor-accordion-body {
                animation: vendor-accordion-in 220ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            @keyframes vendor-accordion-in {
                from {
                    opacity: 0;
                    transform: translateY(-4px);
                }
                to {
                    opacity: 1;
                    transform: none;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .vendor-tab,
                .vendor-caret,
                details[open] .vendor-accordion-body {
                    transition: none;
                    animation: none;
                }
            }
        </style>

        <script>
            // The portal's answer POSTs: disable the submit button while the
            // request is in flight so a double-click cannot post twice. The
            // server re-renders on failure, so a stale disabled state never
            // survives.
            (function () {
                document.querySelectorAll('form[method="POST"]').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        var submit = form.querySelector('button[type="submit"]');
                        if (submit) {
                            submit.disabled = true;
                            submit.setAttribute('aria-busy', 'true');
                        }
                    });
                });
            })();
        </script>
    </body>
</html>
