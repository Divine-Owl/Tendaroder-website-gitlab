<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>
            @if ($mode === 'create')
                {{ $locale === 'en' ? 'Propose' : 'Usulkan' }} {{ $label['id'] }} — {{ config('app.name') }}
            @else
                {{ $label['id'] }} — {{ $row->{$titleColumn} }} — {{ config('app.name') }}
            @endif
        </title>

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
            <header class="border-b border-hairline pb-6">
                @if ($mode === 'create')
                    <h1 class="text-2xl font-medium">{{ tval($copy['propose']) }} {{ $label['id'] }}</h1>
                    <p class="mt-1 text-base text-ink-70">Propose a row of the public content</p>
                @else
                    <h1 class="text-2xl font-medium">{{ $label['id'] }} — {{ $row->{$titleColumn} }}</h1>
                    <p class="mt-1 text-base text-ink-70">Edit the row — the change returns it to menunggu</p>
                @endif
            </header>

            @include('partials.form-errors')

            @if ($notice)
                {{-- The screen's own notice: the pair the notice map carries. --}}
                <div class="mt-8 border-b border-hairline pb-6">
                    <p class="text-base">{{ $notice['id'] }}</p>
                    <p class="mt-1 text-base text-ink-70">{{ $notice['en'] }}</p>
                </div>
            @endif

            <form action="{{ $action }}" method="POST" class="mt-8 flex flex-col gap-8">
                @csrf

                @foreach ($fields as $name => $field)
                    <div>
                        <label for="{{ $name }}" class="block text-[13px] uppercase tracking-[0.14em]">
                            {{ $field['label']['id'] }}
                        </label>
                        <p class="mt-1 text-base text-ink-70">{{ $field['label']['en'] }}</p>

                        @if ($field['input'] === 'textarea')
                            <textarea
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                rows="4"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >{{ old($name, $field['value']) }}</textarea>
                        @elseif ($field['input'] === 'select')
                            <select
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                @foreach ($field['options'] as $option)
                                    <option value="{{ $option['value'] }}" @selected(old($name, $field['value']) === $option['value'])>
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($field['input'] === 'date')
                            <input
                                type="date"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @elseif ($field['input'] === 'integer')
                            <input
                                type="number"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @else
                            <input
                                type="text"
                                id="{{ $name }}"
                                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
                                aria-describedby="{{ $name }}-error"
                                name="{{ $name }}"
                                value="{{ old($name, $field['value']) }}"
                                class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                        @endif

                        @if ($errors->has($name))
                            <p id="{{ $name }}-error" class="mt-2 text-[13px] text-rust">{{ $errors->first($name) }}</p>
                        @endif

                        @if (isset($english[$name]))
                            @foreach ($english[$name] as $line)
                                <p class="mt-2 text-[13px] text-ink-70">{{ $line }}</p>
                            @endforeach
                        @endif
                    </div>
                @endforeach

                {{-- An existing row carries its governance status: the staff's
                     proposal returns to menunggu on save, so the line names the
                     state the visitor is working with. --}}
                @if ($mode === 'edit' && isset($row->status))
                    @php
                        $statusLabel = $row->status->label();
                        $statusTone = match ($row->status) {
                            \App\Enums\KontenStatus::Disetujui => 'text-forest',
                            \App\Enums\KontenStatus::Ditolak => 'text-rust',
                            default => 'text-ink-70',
                        };
                    @endphp
                    <div>
                        <span class="inline-block border border-hairline px-2 py-1 text-[13px] uppercase tracking-[0.14em] {{ $statusTone }}">
                            Status: {{ $statusLabel['id'] }}
                        </span>
                        <p class="mt-1 text-base text-ink-70">{{ $statusLabel['en'] }}</p>
                    </div>
                @endif

                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory transition-colors hover:bg-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    {{ tval($copy['save']) }}
                </button>
            </form>

            <nav class="mt-8">
                <a href="{{ route('content.index') }}" class="border border-hairline px-3 py-2 text-[13px] uppercase tracking-[0.14em] text-ink-70 transition-colors hover:border-ink hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                    Kembali / Back
                </a>
            </nav>
        </main>
    </body>
</html>
