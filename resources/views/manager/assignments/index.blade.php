{{-- The Manager's order-confirmation screen (`/manager/assignments`).

     The Manager-side parity of the vendor portal's assignment UI (owner
     decision 2026-11-09): the same tabs, the same search and the same
     accordion, across every vendor. The Manager is the liaison to the
     customer, so this screen monitors — the vendor's answer chip and the
     staff/owner decision chip sit side by side, and there is no form that
     impersonates either. Every string comes from the controller's COPY map
     through `tval()`. --}}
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
            <header class="border-b border-hairline pb-6">
                <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                    {{ tval(\App\Enums\Role::Manager->label()) }}
                </p>
                <h1 class="mt-2 text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                <p class="mt-3 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
                <p class="mt-4">
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['back']) }}
                    </a>
                </p>
            </header>

            {{-- The tabs, the vendor portal's mapping: Pending = Menunggu,
                 Available = Tersedia, Unavailable = Tidak Tersedia, All = no
                 filter. Each tab keeps the search. --}}
            <nav class="mt-8 border-b border-hairline" aria-label="{{ tval($copy['tabsLabel']) }}">
                <div class="flex flex-wrap gap-x-1">
                    @foreach ($tabs as $key => $filter)
                        @php $active = $key === $tab; @endphp
                        <a
                            href="{{ route('manager.assignments.index', array_filter(['tab' => $key, 'q' => $search])) }}"
                            @if ($active) aria-current="page" @endif
                            @class([
                                'inline-flex min-h-[44px] items-center border-b-2 px-4 text-[13px] uppercase tracking-[0.14em] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                                'border-ink font-medium' => $active,
                                'border-transparent text-ink-70 hover:text-ink' => ! $active,
                            ])
                        >
                            {{ tval($copy['tab'.ucfirst($key)]) }}
                        </a>
                    @endforeach
                </div>
            </nav>

            {{-- The search: event name, `lokasi`, `alamat`, and vendor name.
                 A GET form, so the term lives in the URL and survives a
                 reload; the active tab is hidden so the two compose. --}}
            <form method="GET" action="{{ route('manager.assignments.index') }}" class="mt-6 flex flex-wrap items-end gap-4 border-b border-hairline pb-6">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="min-w-64 flex-1">
                    <label for="q" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['searchLabel']) }}</label>
                    <input
                        id="q"
                        name="q"
                        type="text"
                        value="{{ $search }}"
                        placeholder="{{ tval($copy['searchPlaceholder']) }}"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['apply']) }}
                </button>

                <a href="{{ route('manager.assignments.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['reset']) }}
                </a>
            </form>

            @if ($groups->isEmpty())
                @if ($search !== '')
                    <p class="mt-8 text-base text-ink-70">{{ tval($copy['emptySearch']) }}</p>
                @elseif ($tab !== 'all')
                    <p class="mt-8 text-base text-ink-70">{{ tval($copy['emptyTab']) }}</p>
                @else
                    <p class="mt-8 text-base text-ink-70">{{ tval($copy['emptyAll']) }}</p>
                @endif
            @else
                @foreach ($groups as $group)
                    @php
                        $event = $group['event'];
                        $rows = $group['rows'];
                        $location = $event?->alamat ?: ($event?->lokasi ?? null);
                    @endphp

                    {{-- The per-event accordion, the vendor portal's native
                         `<details>` pattern: the summary carries the event's
                         facts, the body the assignments. --}}
                    <details class="group mt-8 border-t border-hairline pt-4" aria-labelledby="event-{{ $event?->id ?? 'x' }}">
                        <summary class="cursor-pointer list-none">
                            <div class="flex flex-wrap items-baseline justify-between gap-3">
                                <h2 id="event-{{ $event?->id ?? 'x' }}" class="text-xl font-medium">
                                    {{ $event?->nama_event ?? tval($copy['noEvent']) }}
                                </h2>

                                <span class="inline-flex items-center gap-1.5 text-[12px] uppercase tracking-[0.14em] text-ink-70">
                                    {{ tval($copy['accordionDetail']) }}
                                    <svg class="accordion-caret" width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true">
                                        <path d="M1 3.5 5 7.5 9 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </div>

                                <dl class="flex flex-wrap gap-x-8 gap-y-2 text-[13px]">
                                    <div class="flex gap-2">
                                        <dt class="uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['dateLabel']) }}</dt>
                                        <dd class="tabular-nums">{{ $event?->tanggal_event?->format('Y-m-d') ?? '—' }}</dd>
                                    </div>
                                    @if ($event?->jam_mulai)
                                        <div class="flex gap-2">
                                            <dt class="uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['timeLabel']) }}</dt>
                                            <dd class="tabular-nums">{{ $event->jam_mulai }}</dd>
                                        </div>
                                    @endif
                                    @if ($location)
                                        <div class="flex gap-2">
                                            <dt class="uppercase tracking-[0.14em] text-ink-70">{{ tval($copy['locationLabel']) }}</dt>
                                            <dd>{{ $location }}</dd>
                                        </div>
                                    @endif
                                </dl>
                        </summary>

                        <div class="mt-4 accordion-body">
                            @if ($event?->deskripsi)
                                <p class="text-[13px] text-ink-70">
                                    <span class="uppercase tracking-[0.14em]">{{ tval($copy['descriptionLabel']) }}:</span>
                                    {{ $event->deskripsi }}
                                </p>
                            @endif

                            <ul class="mt-4">
                                @foreach ($rows as $row)
                                    @php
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
                                                {{-- The staff/owner decision chip. --}}
                                                <span @class(['border border-hairline px-2 py-1 text-[13px]', $row->status_vendor->tone()])>
                                                    {{ tval($row->status_vendor->label()) }}
                                                </span>

                                                {{-- The vendor's own answer chip, beside it. --}}
                                                <span @class(['border border-hairline px-2 py-1 text-[13px]', $answered->tone()])>
                                                    {{ tval($answered->label()) }}
                                                </span>
                                            </div>
                                        </div>

                                        <p class="mt-3 text-[13px] text-ink-70">
                                            {{ tval($copy['colVendor']) }}: {{ $row->vendor?->nama_vendor ?? tval($copy['noVendor']) }}
                                        </p>

                                        @if ($row->catatan_vendor)
                                            <p class="mt-1 text-[13px] text-ink-70">
                                                {{ tval($copy['colNoteHeading']) }}: {{ $row->catatan_vendor }}
                                            </p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </details>
                @endforeach
            @endif
        </main>

        <style>
            /* The accordion's authored moment: the caret turns with state and
               the revealed body fades down into place. Both gated behind
               reduced-motion. */
            .accordion-caret {
                transition: transform 200ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            details[open] .accordion-caret {
                transform: rotate(180deg);
            }

            @keyframes accordion-in {
                from { opacity: 0; transform: translateY(-4px); }
            }

            .accordion-body {
                animation: accordion-in 220ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            @media (prefers-reduced-motion: reduce) {
                .accordion-caret {
                    transition: none;
                }
                .accordion-body {
                    animation: none;
                }
            }
        </style>
    </body>
</html>
