<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $locale === 'en' ? 'Audit log' : 'Audit' }} — {{ config('app.name') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
            {{-- The self-hosted faces: without this the internal register falls back to system fonts. --}}
            {{ Vite::fonts() }}
        @endif
    </head>
    <body class="min-h-screen bg-ivory font-sans text-ink px-6 py-12">
        <a href="#konten"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:border focus:border-hairline focus:bg-ivory focus:px-4 focus:py-3 focus:text-[13px] focus:uppercase focus:tracking-[0.14em] focus:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-ink">
            {{ $locale === 'en' ? 'Skip to content' : 'Lewati ke konten' }}
        </a>

        @include('partials.sign-out')
        <main id="konten" class="mx-auto w-full max-w-6xl">
            <header class="flex flex-wrap items-end justify-between gap-6 border-b border-hairline pb-6">
                <div>
                    <h1 class="text-2xl font-medium">{{ $locale === 'en' ? 'Audit log' : 'Audit' }}</h1>
                </div>

                <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ $locale === 'en' ? 'Back to the dashboard' : 'Kembali ke dasbor' }}
                </a>
            </header>

            @if ($notice)
                <p class="mt-6 border border-hairline px-4 py-3 text-base">{{ tval($notice) }}</p>
            @endif

            @php
                // The filter bar is one GET form: the register reads, it
                // never writes, so the form can only ever ask a question.
                // The filters that survive into the links are the ones that
                // are actually set.
                $kueri = array_filter([
                    'aktor' => $filters['aktor'],
                    'entitas' => $filters['entitas'],
                    'aksi' => $filters['aksi'],
                    'dari' => $filters['dari'],
                    'sampai' => $filters['sampai'],
                ], fn ($value): bool => $value !== null);

                $adaFilter = $kueri !== [] || $filters['saya'];
            @endphp

            {{-- The filter bar. --}}
            <form
                method="GET"
                action="{{ route('admin.audit.index') }}"
                class="mt-8 flex flex-wrap items-end gap-4 border-b border-hairline pb-6"
                data-fragment-form
                data-fragment-target="#admin-audit-results"
            >
                <div class="min-w-48">
                    <label for="aktor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</label>
                    <select
                        id="aktor"
                        name="aktor"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ $locale === 'en' ? 'All actors' : 'Semua aktor' }}</option>

                        @foreach ($actorOptions as $actor)
                            <option value="{{ $actor->id }}" @selected($filters['aktor'] === $actor->id)>
                                {{ $actor->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-40">
                    <label for="entitas" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entity' : 'Entitas' }}</label>
                    <select
                        id="entitas"
                        name="entitas"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ $locale === 'en' ? 'All entities' : 'Semua entitas' }}</option>

                        @foreach ($entities as $entity)
                            <option value="{{ $entity }}" @selected($filters['entitas'] === $entity)>
                                {{ $entity }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-40">
                    <label for="aksi" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</label>
                    <select
                        id="aksi"
                        name="aksi"
                        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        <option value="">{{ $locale === 'en' ? 'All actions' : 'Semua aksi' }}</option>

                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected($filters['aksi'] === $action)>
                                {{ $action }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="dari" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'From' : 'Dari' }}</label>
                    <input
                        id="dari"
                        type="date"
                        name="dari"
                        value="{{ $filters['dari'] }}"
                        class="mt-2 rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div>
                    <label for="sampai" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'To' : 'Sampai' }}</label>
                    <input
                        id="sampai"
                        type="date"
                        name="sampai"
                        value="{{ $filters['sampai'] }}"
                        class="mt-2 rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="flex items-end gap-4">
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Apply' : 'Terapkan' }}</span>
                    </button>

                    <a href="{{ route('admin.audit.index') }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ $locale === 'en' ? 'Reset' : 'Atur ulang' }}
                    </a>
                </div>
            </form>

            {{-- The "my actions" shortcut: a chip that carries the filters
                 that are already set and adds the actor behind it. It toggles
                 the list in place, so it reports `aria-pressed`, not
                 `aria-current` — no page is named by it. --}}
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <a
                    href="{{ route('admin.audit.index', array_merge($kueri, ['saya' => 1])) }}"
                    aria-pressed="{{ $filters['saya'] ? 'true' : 'false' }}"
                    class="border border-hairline px-3 py-2 text-[13px] uppercase tracking-[0.14em]"
                >
                    {{ $locale === 'en' ? 'My actions' : 'Aksi saya' }}
                </a>

                @if ($filters['saya'])
                    <a
                        href="{{ route('admin.audit.index', $kueri) }}"
                        class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ $locale === 'en' ? 'Show all' : 'Tampilkan semua' }}
                    </a>
                @endif
            </div>

            <div id="admin-audit-results">
                @include('web-manager.audit._results')
            </div>
        </main>
    </body>
</html>
