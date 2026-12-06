@extends('public.layout')

@section('content')
    {{-- Header: title, subline and the placeholder label
         (concept/pages/permits.md:12). --}}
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

    {{-- The three documents as a hairline table: the name, the placeholder
         number and the placeholder state (concept/pages/permits.md:12-16).
         The number is never a real one and the state is a placeholder too —
         fabricating either is forbidden (concept/pages/permits.md:20-21). --}}
    <section class="mx-auto w-full max-w-7xl px-6 pb-16 md:pb-24">
        <dl>
            @foreach ($english['rows'] as $row)
                <div class="grid gap-2 border-t border-hairline py-4 md:grid-cols-3 md:items-baseline md:gap-8">
                    <dt class="text-[17px] leading-[1.3]">{{ tval($row['name']) }}</dt>
                    <dd class="text-[15px] tabular-nums">{{ $row['number'] }}</dd>
                    <dd class="text-[13px] uppercase tracking-[0.14em]">
                        {{ tval($row['status']) }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>
@endsection
