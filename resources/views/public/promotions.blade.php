@extends('public.layout')

@section('content')
    {{-- Header: title, subline and the placeholder label
         (concept/pages/promotions.md:19). --}}
    <section class="mx-auto w-full max-w-7xl px-6 py-16 md:py-24">
        <h1 class="font-display text-[32px] leading-[1.05] tracking-[-0.02em] md:text-[40px]">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 max-w-[68ch] text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>
        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
            {{ tval($english['placeholder']) }}
        </p>
    </section>

    {{-- The editorial band: no badge, no countdown, the period in caps
         (concept/pages/promotions.md:21-26, concept/11-ui-visual-direction.md:232). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        @if ($promotions->isEmpty())
            <p class="max-w-[68ch] text-base text-ink-70">
                {{ tval($english['empty']) }}
            </p>
        @else
            <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                @foreach ($promotions as $promotion)
                    <article class="border-t border-hairline pt-6">
                        <h2 class="text-[22px] leading-[1.1]">{{ $promotion->judul }}</h2>

                        {{-- The discount is a fact, not a badge. --}}
                        <p class="mt-3 text-[13px] uppercase tracking-[0.14em]">{{ $promotion->potongan }}</p>

                        <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($english['period']) }} {{ $tanggal($promotion->mulai) }} — {{ $tanggal($promotion->selesai) }}
                        </p>

                        {{-- The state carries its own text; colour is never the
                             only signal (concept/11-ui-visual-direction.md:263-265). --}}
                        <p class="mt-4 text-[13px] uppercase tracking-[0.14em]">
                            {{ tval($english[$promotion->isActive() ? 'active' : 'ended']) }}
                        </p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
