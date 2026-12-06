{{-- The Manager's catalogue-item list (`/manager/items`).

     Every item, its supplier and its tab. The Manager owns the structure
     (owner decision 2026-11-09): it edits and retires any item, not only the
     ones it wrote, and is the highest authority on the catalogue — it
     approves and rejects the pending rows. The gate is the controller's, so
     this screen is only ever rendered to a Manager.

     The listing filters by tab (`?tab=konfirmed|pending|rejected`) and by a
     search term (`?cari=`) that matches the item's name, its category, its
     vendor or its description. An unknown tab is "All". --}}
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
        <main id="konten" class="mx-auto w-full max-w-6xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ tval($copy['title']) }}</h1>
                    <p class="mt-3 max-w-2xl text-base text-ink-70">{{ tval($copy['lede']) }}</p>
                </div>

                <a
                    href="{{ route('manager.items.create') }}"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ tval($copy['addItem']) }}
                </a>
            </header>

            @if (session('notice'))
                <div role="status" class="notice-anim mt-6 border border-forest px-4 py-3">
                    <p class="text-[13px] text-forest">{{ tval(session('notice')) }}</p>
                </div>
            @endif

            <nav class="mt-8 flex flex-wrap items-center gap-2" aria-label="Filter">
                @foreach (['all' => 'tabAll', 'konfirmed' => 'tabKonfirmed', 'pending' => 'tabPending', 'rejected' => 'tabRejected'] as $key => $copyKey)
                    <a
                        href="{{ route('manager.items.index', array_filter([
                            'tab' => $key === 'all' ? null : $key,
                            'cari' => $cari !== '' ? $cari : null,
                        ])) }}"
                        @if ($tab === $key) aria-current="page" @endif
                        class="inline-flex min-h-[44px] items-center justify-center border px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink {{ $tab === $key ? 'border-ink bg-paper text-ink' : 'border-hairline text-ink-70 hover:text-ink' }}"
                    >
                        {{ tval($copy[$copyKey]) }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('manager.items.index') }}" class="mt-6 flex flex-wrap items-center gap-3">
                <label for="cari" class="sr-only">{{ tval($copy['searchLabel']) }}</label>
                <input
                    id="cari"
                    type="search"
                    name="cari"
                    value="{{ $cari }}"
                    placeholder="{{ tval($copy['searchPlaceholder']) }}"
                    class="min-w-[280px] flex-1 border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                />
                @if ($tab !== 'all')
                    <input type="hidden" name="tab" value="{{ $tab }}" />
                @endif
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                >
                    {{ tval($copy['searchLabel']) }}
                </button>
            </form>

            @if ($items->isEmpty())
                <p class="py-16 text-base text-ink-70">{{ tval($copy['empty']) }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="mt-8 w-full min-w-[680px] border-collapse text-left" aria-label="{{ tval($copy['title']) }}">
                        <thead>
                            <tr class="border-b border-hairline">
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colImage']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colName']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colVendor']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colCategory']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colJenis']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-right text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colPrice']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colStatus']) }}</th>
                                <th scope="col" class="py-3 pr-4 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colDescription']) }}</th>
                                <th scope="col" class="py-3 text-[11px] uppercase tracking-[0.14em]">{{ tval($copy['colActions']) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                @php
                                    $price = $item->hargaTerendah();
                                    $pending = $item->status->value === \App\Enums\KontenStatus::Menunggu->value
                                        || $item->status->value === \App\Enums\KontenStatus::Draf->value;
                                @endphp
                                <tr class="border-b border-hairline">
                                    <td class="py-3 pr-4">
                                        @if ($item->media)
                                            <img
                                                src="{{ $item->media->url() }}"
                                                alt="{{ $item->media->alt_text }}"
                                                loading="lazy"
                                                decoding="async"
                                                class="h-12 w-16 object-cover border border-hairline"
                                            />
                                        @else
                                            <span class="flex h-12 w-16 items-center justify-center border border-hairline text-[12px] uppercase tracking-[0.14em] text-ink">
                                                {{ tval($copy['noImage']) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="max-w-[180px] truncate py-3 pr-4 text-[13px]" title="{{ $item->nama }}">{{ $item->nama }}</td>
                                    <td class="py-3 pr-4 text-[13px]">{{ $item->vendor?->nama_vendor ?? tval($copy['noVendor']) }}</td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        {{ $item->category ? tval($item->category->label()) : tval($copy['noCategory']) }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">{{ tval($item->jenis->label()) }}</td>
                                    <td class="py-3 pr-4 text-right text-[13px] tabular-nums">
                                        {{ $price === null ? '—' : 'Rp '.number_format($price, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 pr-4 text-[13px]">
                                        <span @class(['border border-hairline px-2 py-1', $statusTones[$item->status->value] ?? ''])>
                                            {{ tval($item->status->label()) }}
                                        </span>
                                    </td>
                                    <td class="max-w-[220px] truncate py-3 pr-4 text-[13px] text-ink-70" title="{{ $item->deskripsi }}">
                                        {{ $item->deskripsi ? \Illuminate\Support\Str::limit($item->deskripsi, 90) : '—' }}
                                    </td>
                                    <td class="py-3">
                                       <div class="flex flex-wrap items-center gap-2">
                                           <x-tooltip id="edit-{{ $item->id }}" :hint="['id' => 'Ubah item ini', 'en' => 'Edit this item']">
                                               <a
                                                   href="{{ route('manager.items.edit', $item->getKey()) }}"
                                                   class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] hover:bg-paper focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                               >
                                                   {{ tval($copy['edit']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                               </a>
                                           </x-tooltip>

                                           <form method="POST" action="{{ route('manager.items.destroy', $item->getKey()) }}">
                                               @csrf
                                               @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                               @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif
                                               <x-tooltip id="deactivate-{{ $item->id }}" :hint="['id' => 'Nonaktifkan item ini', 'en' => 'Deactivate this item']">
                                                   <button
                                                       type="submit"
                                                       class="inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust hover:bg-rust hover:text-ivory"
                                                   >
                                                       {{ tval($copy['deactivate']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                   </button>
                                               </x-tooltip>
                                           </form>

                                           @if ($pending)
                                               <form method="POST" action="{{ route('manager.items.approve', $item->getKey()) }}">
                                                   @csrf
                                                   @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                                   @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif
                                                   <x-tooltip id="approve-{{ $item->id }}" :hint="['id' => 'Setujui item ini agar tayang', 'en' => 'Approve this item to go live']">
                                                       <button
                                                           type="submit"
                                                           class="inline-flex min-h-[44px] items-center justify-center border border-forest px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-forest transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest hover:bg-forest hover:text-ivory"
                                                       >
                                                           {{ tval($copy['approve']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                       </button>
                                                   </x-tooltip>
                                               </form>

                                               <details class="border border-hairline">
                                                   <summary class="inline-flex min-h-[44px] cursor-pointer items-center justify-center px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust hover:bg-rust/5">
                                                       {{ tval($copy['reject']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                   </summary>
                                                    <div class="border-t border-hairline px-3 py-3">
                                                        <form method="POST" action="{{ route('manager.items.reject', $item->getKey()) }}">
                                                            @csrf
                                                            @if ($tab !== 'all') <input type="hidden" name="tab" value="{{ $tab }}"> @endif
                                                            @if ($cari !== '') <input type="hidden" name="cari" value="{{ $cari }}"> @endif
                                                            <label for="catatan-{{ $item->id }}" class="block text-[13px] uppercase tracking-[0.14em]">
                                                                {{ tval($copy['rejectNote']) }}
                                                            </label>
                                                            <textarea
                                                                id="catatan-{{ $item->id }}"
                                                                name="catatan"
                                                                rows="2"
                                                                required
                                                                maxlength="500"
                                                                class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                                                            ></textarea>
                                                            <p class="mt-1 text-xs text-ink-70">{{ tval($copy['requiresRejectNote']) }}</p>
                                                            <button
                                                                type="submit"
                                                                class="mt-2 inline-flex min-h-[44px] items-center justify-center border border-rust px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-rust focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                                                            >
                                                                {{ tval($copy['reject']) }}<span class="sr-only"> — {{ $item->nama }}</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </details>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </main>

        <style>
            /* Post-action confirmation: the flashed notice rises in so the
               result of the last decision is legible. Gated behind
               reduced-motion. */
            @keyframes notice-in {
                from { opacity: 0; transform: translateY(-4px); }
            }

            .notice-anim {
                animation: notice-in 240ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            @media (prefers-reduced-motion: reduce) {
                .notice-anim {
                    animation: none;
                }
            }
        </style>

        <script>
            // Guard against double-submission: disable the submitting button.
            (function () {
                document.querySelectorAll('form').forEach(function (form) {
                    form.addEventListener('submit', function () {
                        var btn = form.querySelector('button[type="submit"]');
                        if (btn && !btn.disabled) {
                            btn.disabled = true;
                            btn.classList.add('opacity-60');
                        }
                    });
                });
            })();
        </script>
    </body>
</html>
