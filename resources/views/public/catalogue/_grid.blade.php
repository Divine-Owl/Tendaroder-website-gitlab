{{-- The spec-plate grid: 3 columns desktop, 2 tablet, 1 mobile
     (concept/pages/catalogue.md:105-123). Shared with the fragment endpoint
     (CatalogueController@index), which swaps this region in place inside
     #catalogue-grid. --}}
<section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
    @if ($items->isEmpty())
        {{-- The empty state names what the visitor is looking at: the bare
             catalogue when no tab is chosen, the chosen category otherwise —
             a real sentence, not a blank grid. --}}
        <p class="max-w-[68ch] text-base text-ink-70">
            {{ $activeCategory !== null ? tval($english['kategori.empty']) : tval($english['empty']) }}
        </p>
    @else
        <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($items as $item)
                @php
                    $vendorName = $item->vendor?->nama_vendor;
                    // The one home of the figure: a single item's own `harga`,
                    // a package item's cheapest tier.
                    $hargaTerendah = $item->hargaTerendah();
                @endphp
                <article class="border-t border-hairline pt-6">
                    {{-- The 4:5 photo (concept/pages/catalogue.md:117). --}}
                    <div class="aspect-[4/5] w-full overflow-hidden bg-paper">
                        @include('public.components.media-frame', [
                            'media' => $item->media,
                            'ratio' => '4/5',
                            'alt' => $item->nama,
                        ])
                    </div>

                    {{-- Item name and capacity. --}}
                    <h2 class="mt-5 text-title leading-[1.1]">
                        {{ $item->nama }}
                    </h2>

                    {{-- The vendor the item comes from (owner decision
                         2026-11-09): a category may hold several vendors' items,
                         so the card names the one supplying it. A company-owned
                         item carries no line at all rather than an empty one. --}}
                    @if ($vendorName)
                        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($english['vendor']) }} — <span class="normal-case tracking-normal">{{ $vendorName }}</span>
                        </p>
                    @endif

                    <p class="mt-2 text-base text-ink-70">{{ $item->kapasitas }}</p>

                    @if ($item->harga_m2)
                        <p class="mt-1 text-[13px] uppercase tracking-[0.14em] text-brand-blue">
                            {{ $rupiah($item->harga_m2) }} / m²
                        </p>
                    @endif

                    {{-- The availability chip — colour is never the only signal
                         (concept/pages/catalogue.md:108-109, 121). The enum's
                         own value is the copy key, so the chip never guesses a
                         word the specification did not write. --}}
                    <p class="mt-3 inline-block border border-hairline px-3 py-1.5 text-[13px] uppercase tracking-[0.14em]">
                        {{ tval($english[$item->ketersediaan?->value ?? 'Tersedia']) }}
                    </p>

                    {{-- The price: a single item is one thing at one price and
                         lists no sizes; a package item keeps its tiers, right-
                         aligned and tabular, hairline between rows
                         (concept/pages/catalogue.md:118). --}}
                    <dl class="mt-5">
                        @if ($item->isSingle())
                            @if ($hargaTerendah !== null)
                                <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                                    <dt class="text-[13px] uppercase tracking-[0.14em]">
                                        {{ tval($item->jenis->label()) }}
                                    </dt>
                                    <dd class="text-[15px] tabular-nums">
                                        {{ $rupiah($hargaTerendah) }}
                                    </dd>
                                </div>
                            @endif
                        @else
                            @foreach ($item->packages as $package)
                                <div class="flex items-baseline justify-between gap-4 border-t border-hairline py-2">
                                    <dt class="text-[13px] uppercase tracking-[0.14em]">
                                        {{ $package->tier }}
                                    </dt>
                                    <dd class="text-[15px] tabular-nums">
                                        {{ $rupiah($package->harga) }}
                                    </dd>
                                </div>
                            @endforeach
                        @endif
                    </dl>

                    {{-- The "Pesan" link — 1px outline, caps text
                         (concept/pages/catalogue.md:110, 122). --}}
                    <p class="mt-5">
                        <x-button href="{{ route('booking', ['item' => $item->slug]) }}" variant="secondary">
                            {{ tval($english['pesan']) }}
                        </x-button>
                    </p>
                </article>
            @endforeach
        </div>

        {{-- Pagination — the shared component; the fragment target makes each
             page link swap this grid in place (resources/js/app.js). --}}
        @if ($items->hasPages())
            <x-pagination :paginator="$items" :data-fragment-target="'#catalogue-grid'" />
        @endif
    @endif
</section>
