@extends('public.layout')

@section('content')
    {{-- The gate (concept/pages/consultation.md:11-15): the alert, the two
         links and — for a signed-in account that is not a Client — why the
         form is not for them. No form markup at all: a disabled form is a
         lie. --}}
    <section class="mx-auto w-full max-w-[640px] px-6 py-16 md:py-24">
        <h1 class="font-display text-[32px] leading-[1.05] tracking-[-0.02em] md:text-[40px]">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>

        <div class="mt-10 border-t border-hairline pt-6">
            <p class="text-[17px] leading-[1.6]">
                {{ tval($english['gate.guest']) }}
            </p>

            {{-- Both links carry the page the visitor came from, so the
                 sign-in and the registration return them to it. --}}
            <p class="mt-6 flex flex-wrap gap-x-8 gap-y-2">
                <a href="{{ route('login', ['intended' => $intended]) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline">
                    {{ tval($english['gate.signIn']) }}
                </a>
                <a href="{{ route('register', ['intended' => $intended]) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline">
                    {{ tval($english['gate.register']) }}
                </a>
            </p>
        </div>

        @if ($mode === 'role')
            <div class="mt-10 border-t border-hairline pt-6">
                <p class="text-[17px] leading-[1.6]">
                    {{ tval($english['gate.role']) }}
                </p>

                <p class="mt-6">
                    <a href="{{ route('dashboard') }}" class="text-[13px] uppercase tracking-[0.14em] underline">
                        {{ tval($english['gate.dashboard']) }}
                    </a>
                </p>
            </div>
        @endif
    </section>
@endsection
