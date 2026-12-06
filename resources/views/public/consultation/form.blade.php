@extends('public.layout')

@section('content')
    {{-- The consultation form (concept/pages/consultation.md:17-25). One
         column, 640px at most, small-caps labels above the fields, and 1px
         underlines instead of boxes (concept/11-ui-visual-direction.md:233). --}}
    <section class="mx-auto w-full max-w-[640px] px-6 py-16 md:py-24">
        <h1 class="font-display text-section-sm leading-[1.05] tracking-[-0.02em] md:text-section">
            {{ tval($english['title']) }}
        </h1>
        <p class="mt-3 text-base text-ink-70">
            {{ tval($english['subline']) }}
        </p>

        <form method="POST" action="{{ route('consultation.store') }}" class="mt-10">
            @csrf

            <div>
                <label for="topik" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.topik']) }}
                </label>
                <input
                    id="topik"
                    type="text"
                    name="topik"
                    aria-invalid="{{ $errors->has('topik') ? 'true' : 'false' }}"
                    aria-describedby="topik-error"
                    value="{{ old('topik') }}"
                    required
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                />

                @if ($errors->has('topik'))
                    @foreach ($errors->get('topik') as $message)
                        <p @if ($loop->first) id="topik-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['topik'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            <div class="mt-8">
                <label for="preferensi_waktu" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.preferensi_waktu']) }}
                </label>
                <input
                    id="preferensi_waktu"
                    type="text"
                    name="preferensi_waktu"
                    aria-invalid="{{ $errors->has('preferensi_waktu') ? 'true' : 'false' }}"
                    aria-describedby="preferensi_waktu-error"
                    value="{{ old('preferensi_waktu') }}"
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                />

                @if ($errors->has('preferensi_waktu'))
                    @foreach ($errors->get('preferensi_waktu') as $message)
                        <p @if ($loop->first) id="preferensi_waktu-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['preferensi_waktu'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            <div class="mt-8">
                <label for="keterangan" class="block text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['field.keterangan']) }}
                </label>
                <textarea
                    id="keterangan"
                    name="keterangan"
                    aria-invalid="{{ $errors->has('keterangan') ? 'true' : 'false' }}"
                    aria-describedby="keterangan-error"
                    rows="4"
                    class="mt-1 w-full border-b border-hairline bg-transparent px-0 py-2 text-base focus:border-b-2 focus:border-ink focus-visible:outline-2 focus-visible:outline-ink focus-visible:outline-offset-2"
                >{{ old('keterangan') }}</textarea>

                @if ($errors->has('keterangan'))
                    @foreach ($errors->get('keterangan') as $message)
                        <p @if ($loop->first) id="keterangan-error" @endif class="mt-2 text-sm text-rust">{{ $message }}</p>
                    @endforeach
                    @foreach ($englishErrors['keterangan'] ?? [] as $line)
                        <p class="mt-1 text-sm text-rust">{{ $line }}</p>
                    @endforeach
                @endif
            </div>

            {{-- The account's own details, as text: a read-only input posts,
                 and a posted value is a value a crafted request can change. --}}
            <div class="mt-10 border-t border-hairline pt-6">
                <p class="text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['contact.email']) }}
                </p>
                <p class="mt-2 text-[17px]">{{ $email }}</p>

                <p class="mt-6 text-[13px] uppercase tracking-[0.14em]">
                    {{ tval($english['contact.telepon']) }}
                </p>
                <p class="mt-2 text-[17px]">{{ $telepon }}</p>

                <p class="mt-4 text-base text-ink-70">
                    {{ tval($english['contact']) }}
                </p>
            </div>

            <x-button type="submit" variant="primary" class="mt-10">
                {{ tval($english['submit']) }}
            </x-button>
        </form>
    </section>
@endsection
