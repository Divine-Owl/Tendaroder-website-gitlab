{{-- The tent calculator (the "Kalkulator" form) as a reusable section. It is
     the body of both the standalone /kalkulator page (public.calculator) and
     the homepage's calculator band (public.home). The estimate is server-
     rendered from the query string, so the form is shareable and works with
     its own submit; app.js only re-submits it as the visitor types. --}}
@php
    // The host page chooses the heading: the standalone /kalkulator renders an
    // h1 with the calculator's own title; the homepage embeds the form under an
    // h2 section title. Everything else is shared.
    $headingLevel = $headingLevel ?? 'h1';
    $headingTitle = $headingTitle ?? $english['title'];
    $headingSubline = $headingSubline ?? $english['subline'];
    $sectionClass = $sectionClass ?? 'mx-auto w-full max-w-7xl px-6 py-16 md:py-24';
@endphp
<section {!! $sectionAttrs ?? '' !!} class="{{ $sectionClass }}">
    <{{ $headingLevel }} class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
        {{ tval($headingTitle) }}
    </{{ $headingLevel }}>
    <p class="mt-3 max-w-[68ch] text-base text-ink-70">
        {{ tval($headingSubline) }}
    </p>

    <div class="mt-12 grid gap-10 lg:grid-cols-[1.4fr_1fr] lg:gap-12">
        <form method="GET" action="{{ route('calculator.index') }}" data-calculator-form class="min-w-0">
            <div>
                <label for="tamu" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.tamu']) }}
                </label>
                <p id="tamu-bantuan" class="mt-2 max-w-[52ch] text-sm text-ink-70">
                    {{ tval($english['field.tamu.help']) }}
                </p>
                <input
                    id="tamu"
                    name="tamu"
                    type="number"
                    inputmode="numeric"
                    min="10"
                    max="5000"
                    step="10"
                    required
                    aria-describedby="tamu-bantuan"
                    value="{{ $headcount }}"
                    class="mt-3 min-h-[44px] w-full max-w-[240px] rounded-[2px] border border-hairline bg-transparent px-3 py-2 text-base tabular-nums focus:outline-2 focus:outline-offset-2 focus:outline-ink"
                />
            </div>

            @php
                // The three layouts, as the radios render them: value, copy
                // key of the name, of the plain-words note, and of the
                // density it implies.
                $layoutOptions = [
                    ['value' => 'berdiri', 'label' => 'layout.berdiri', 'note' => 'layout.berdiri.note', 'density' => 'density.berdiri'],
                    ['value' => 'banquet', 'label' => 'layout.banquet', 'note' => 'layout.banquet.note', 'density' => 'density.banquet'],
                    ['value' => 'booth', 'label' => 'layout.booth', 'note' => 'layout.booth.note', 'density' => 'density.booth'],
                ];
            @endphp

            <fieldset class="mt-10">
                <legend class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.tata_letak']) }}
                </legend>

                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($layoutOptions as $option)
                        <label @class([
                            'group flex min-h-[44px] cursor-pointer items-start gap-3 border border-hairline bg-transparent p-4 motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink',
                            'border-ink -outline-offset-1 outline-1 outline-ink' => $layout === $option['value'],
                        ])>
                            <input
                                type="radio"
                                name="tata_letak"
                                value="{{ $option['value'] }}"
                                @checked($layout === $option['value'])
                                class="mt-1 h-4 w-4 shrink-0 accent-ink"
                            />
                            <span class="min-w-0">
                                <span class="block text-base leading-[1.3]">{{ tval($english[$option['label']]) }}</span>
                                <span class="mt-1 block text-sm text-ink-70">{{ tval($english[$option['note']]) }}</span>
                                <span class="mt-2 block text-[13px] uppercase tracking-[0.14em] tabular-nums text-ink-70">
                                    {{ tval($english[$option['density']]) }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="mt-10">
                <legend class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.tenda']) }}
                </legend>
                <p class="mt-2 max-w-[52ch] text-sm text-ink-70">
                    {{ tval($english['field.tenda.help']) }}
                </p>

                @if ($tents === [])
                    <p class="mt-3 border border-hairline p-4 text-base text-ink-70">
                        {{ tval($english['noTents']) }}
                    </p>
                @else
                    <div class="mt-3 grid gap-3">
                        @foreach ($tents as $tent)
                            <label @class([
                                'group flex min-h-[44px] cursor-pointer items-start gap-3 border border-hairline bg-transparent p-4 motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:border-ink',
                                'border-ink -outline-offset-1 outline-1 outline-ink' => $selectedTent === $tent['slug'],
                            ])>
                                <input
                                    type="radio"
                                    name="tenda"
                                    value="{{ $tent['slug'] }}"
                                    @checked($selectedTent === $tent['slug'])
                                    class="mt-1 h-4 w-4 shrink-0 accent-ink"
                                />
                                <span class="min-w-0">
                                    <span class="block text-base leading-[1.3]">{{ $tent['nama'] }}</span>
                                    <span class="mt-2 block text-[13px] uppercase tracking-[0.14em] tabular-nums">
                                        {{ $rupiah($tent['harga_m2']) }} {{ tval($english['perM2']) }}
                                    </span>
                                    <span class="mt-1 block text-sm text-ink-70">
                                        {{ tval($english['sizes']) }}: {{ implode(' · ', $tent['sizes']) }}
                                    </span>
                                    {{-- How this type grows: free-form with a floor, one
                                         original size that larger orders multiply, or several
                                         listed bays that continue the same step. --}}
                                    <span class="mt-1 block text-sm text-ink-70">
                                        @if ($tent['module'] === null)
                                            {{ tval($english['tent.freeform']) }}
                                        @elseif (count($tent['sizes']) === 1)
                                            {{ str_replace(':size', $tent['module'].' × '.$tent['module'].' m', tval($english['tent.modular.one'])) }}
                                        @else
                                            {{-- `:sizes` before `:size`: the longer token
                                                 contains the shorter one, and str_replace
                                                 works left to right. --}}
                                            {{ str_replace(
                                                [':sizes', ':size'],
                                                [implode(', ', $tent['sizeLabels']), $tent['module'].' × '.$tent['module'].' m'],
                                                tval($english['tent.modular.many']),
                                            ) }}
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </fieldset>

            <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3">
                <x-button type="submit" variant="primary" icon>
                    {{ tval($english['submit']) }}
                </x-button>
                <x-button variant="text" href="{{ route('calculator.index') }}">
                    {{ tval($english['reset']) }}
                </x-button>
            </div>
        </form>

        {{-- The answer. One live region so a re-render announces itself, and
             `data-calculator-result` so app.js can find the panel it is
             refreshing. --}}
        <aside
            data-calculator-result
            class="min-w-0 self-start border border-hairline p-8"
        >
            {{-- The live region sits inside the landmark rather than on it:
                 `aside` keeps its complementary role, and the panel still
                 announces its re-render. --}}
            <div role="status" aria-live="polite" aria-atomic="true">
                @if ($estimate === null)
                    <p class="max-w-[36ch] text-base leading-[1.6] text-ink-70">
                        {{ tval($english['result.empty']) }}
                    </p>
                @else
                    {{-- The erected area is the answer, so it carries the page:
                         the unit is metadata, not a headline. It is the billed
                         area, not the requirement, so the arithmetic under it
                         adds up when the visitor checks it. --}}
                    <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                        {{ tval($english['result.area']) }}
                    </p>
                    <p class="mt-2 flex items-baseline gap-x-2">
                        <span class="font-display text-[64px] leading-none tabular-nums">{{ number_format($estimate['billedArea'], 0, ',', '.') }}</span>
                        <span class="text-base text-ink-70">m²</span>
                    </p>

                    <div class="mt-8 border-t border-hairline pt-6">
                        <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                            {{ tval($english['result.size']) }}
                        </p>
                        <p class="mt-2 flex flex-wrap items-baseline gap-x-2 text-title tabular-nums">
                            <span>{{ $estimate['label'] }}</span>
                            @if ($estimate['custom'])
                                <span class="text-base text-ink-70">{{ tval($english['result.custom']) }}</span>
                            @endif
                        </p>
                    </div>

                    <div class="mt-6 border-t border-hairline pt-6">
                        <p class="text-[13px] uppercase tracking-[0.14em] text-ink-70">
                            {{ tval($english['result.price']) }}
                        </p>
                        <p class="mt-2 text-lead tabular-nums">{{ $rupiah($estimate['price']) }}</p>
                        <p class="mt-1 text-sm text-ink-70">
                            ± <span class="tabular-nums">{{ $rupiah($estimate['perPerson']) }}</span>
                            {{ tval($english['result.perPerson']) }}
                        </p>
                    </div>

                    {{-- The figures behind the figures: the visitor can check the
                         arithmetic instead of trusting it. --}}
                    <dl class="mt-8 border-t border-hairline text-sm">
                        <div class="flex items-baseline justify-between gap-x-4 border-b border-hairline py-2">
                            <dt class="text-ink-70">{{ tval($english['assumption.headcount']) }}</dt>
                            <dd class="tabular-nums">{{ number_format($estimate['headcount'], 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-x-4 border-b border-hairline py-2">
                            <dt class="text-ink-70">{{ tval($english['assumption.density']) }}</dt>
                            <dd>{{ tval($english['density.'.$estimate['layout']]) }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-x-4 border-b border-hairline py-2">
                            <dt class="text-ink-70">{{ tval($english['assumption.needed']) }}</dt>
                            <dd class="tabular-nums">{{ number_format($estimate['area'], 0, ',', '.') }} m²</dd>
                        </div>
                        @if ($estimate['module'] !== null)
                            <div class="flex items-baseline justify-between gap-x-4 border-b border-hairline py-2">
                                <dt class="text-ink-70">{{ tval($english['assumption.module']) }}</dt>
                                <dd class="tabular-nums">{{ $estimate['module'] }} × {{ $estimate['module'] }} m</dd>
                            </div>
                        @endif
                        <div class="flex items-baseline justify-between gap-x-4 border-b border-hairline py-2">
                            <dt class="text-ink-70">{{ tval($english['assumption.floor']) }}</dt>
                            <dd class="tabular-nums">24 m²</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-x-4 py-2">
                            <dt class="text-ink-70">{{ tval($english['assumption.rate']) }}</dt>
                            <dd class="tabular-nums">{{ $rupiah($estimate['rate']) }} {{ tval($english['perM2']) }}</dd>
                        </div>
                    </dl>

                    <p class="mt-6 max-w-[44ch] text-sm leading-[1.6] text-ink-70">
                        {{ tval($english['result.disclaimer']) }}
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-hairline pt-6">
                        <x-button href="{{ $bookingUrl }}" variant="primary" icon>
                            {{ tval($english['result.book']) }}
                        </x-button>
                        <x-button href="{{ route('consultation.create') }}" variant="text">
                            {{ tval($english['result.consult']) }}
                        </x-button>
                    </div>
                @endif
            </div>
        </aside>
    </div>
</section>
