{{-- The Manager's testimonial form (`/manager/testimonials/create|{testimonial}/edit`).

     A review is one quote, who said it, the context it belongs to, an
     optional source, and an optional order. The Manager adds it as a draft,
     then posts it when it should appear on the site. The gate is the
     controller's, on the screen and the POST alike. --}}
@php
    $isEdit = $testimonial->exists;
    $action = $isEdit
        ? route('manager.testimonials.update', $testimonial)
        : route('manager.testimonials.store');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ tval($isEdit ? $copy['formEditTitle'] : $copy['formCreateTitle']) }} — {{ config('app.name') }}</title>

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
        <main id="konten" class="mx-auto w-full max-w-2xl">
            <header class="border-b border-hairline pb-6">
                <h1 class="text-2xl font-medium">{{ tval($isEdit ? $copy['formEditTitle'] : $copy['formCreateTitle']) }}</h1>
            </header>

            @include('partials.form-errors')

            <form method="POST" action="{{ $action }}" class="mt-8">
                @csrf

                <div>
                    <label for="kutipan" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldQuote']) }}</label>
                    <textarea
                        id="kutipan"
                        name="kutipan"
                        rows="4"
                        required
                        maxlength="1000"
                        aria-invalid="{{ $errors->has('kutipan') ? 'true' : 'false' }}"
                        aria-describedby="kutipan-error"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >{{ old('kutipan', $testimonial->kutipan) }}</textarea>
                    @if ($errors->has('kutipan'))
                        @foreach ($errors->get('kutipan') as $message)
                            <p @if ($loop->first) id="kutipan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="pemberi" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldBy']) }}</label>
                    <input
                        id="pemberi"
                        type="text"
                        name="pemberi"
                        required
                        maxlength="255"
                        aria-invalid="{{ $errors->has('pemberi') ? 'true' : 'false' }}"
                        aria-describedby="pemberi-error"
                        value="{{ old('pemberi', $testimonial->pemberi) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('pemberi'))
                        @foreach ($errors->get('pemberi') as $message)
                            <p @if ($loop->first) id="pemberi-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="konteks" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldContext']) }}</label>
                    <input
                        id="konteks"
                        type="text"
                        name="konteks"
                        maxlength="255"
                        aria-invalid="{{ $errors->has('konteks') ? 'true' : 'false' }}"
                        aria-describedby="konteks-error"
                        value="{{ old('konteks', $testimonial->konteks) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('konteks'))
                        @foreach ($errors->get('konteks') as $message)
                            <p @if ($loop->first) id="konteks-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="sumber" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldSource']) }}</label>
                    <input
                        id="sumber"
                        type="text"
                        name="sumber"
                        maxlength="255"
                        aria-invalid="{{ $errors->has('sumber') ? 'true' : 'false' }}"
                        aria-describedby="sumber-error"
                        value="{{ old('sumber', $testimonial->sumber) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('sumber'))
                        @foreach ($errors->get('sumber') as $message)
                            <p @if ($loop->first) id="sumber-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-4">
                    <label for="urutan" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['fieldNumber']) }}</label>
                    <input
                        id="urutan"
                        type="number"
                        name="urutan"
                        min="0"
                        step="1"
                        inputmode="numeric"
                        aria-invalid="{{ $errors->has('urutan') ? 'true' : 'false' }}"
                        aria-describedby="urutan-error"
                        value="{{ old('urutan', $testimonial->urutan) }}"
                        class="mt-1 w-full border border-hairline rounded-none px-3 py-2 text-base tabular-nums focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    />
                    @if ($errors->has('urutan'))
                        @foreach ($errors->get('urutan') as $message)
                            <p @if ($loop->first) id="urutan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                        @endforeach
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center bg-ink px-4 py-2 text-[13px] uppercase tracking-[0.14em] text-ivory focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['save']) }}
                    </button>

                    <a
                        href="{{ route('manager.testimonials.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center border border-ink px-3 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        {{ tval($copy['cancel']) }}
                    </a>
                </div>
            </form>
        </main>

        <script>
            // Guard against double-submission: disable the submitting button.
            (function () {
                var form = document.querySelector('form');
                if (!form) return;
                form.addEventListener('submit', function () {
                    var btn = form.querySelector('button[type="submit"]');
                    if (btn && !btn.disabled) {
                        btn.disabled = true;
                        btn.classList.add('opacity-60');
                    }
                });
            })();
        </script>
    </body>
</html>
