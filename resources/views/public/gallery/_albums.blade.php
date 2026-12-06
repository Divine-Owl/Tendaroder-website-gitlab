{{-- Album grid + pagination fragment (concept/pages/gallery.md:67-68, 80). --}}
{{-- Rendered either inside #gallery-grid on the index (in-place filter swap)
     or as the JSON fragment the JS helper injects. Receives $albums,
     $english, $activeJenis, $locale. --}}
@if ($albums->isEmpty())
    <p class="max-w-[68ch] text-base text-ink-70">
        {{ tval($english['index.empty']) }}
    </p>
    <p class="mt-4">
        <a href="{{ route('contact') }}"
           class="text-[13px] uppercase tracking-[0.14em] underline">
            {{ tval($english['index.empty.cta']) }}
        </a>
    </p>
@else
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
        @foreach ($albums as $albumItem)
            <article class="border-t border-hairline pt-6">
                <a href="{{ route('gallery.show', $albumItem->id) }}" class="block">
                    {{-- The 3:2 full-bleed cover (concept/pages/gallery.md:59). --}}
                    <div class="aspect-[3/2] w-full overflow-hidden bg-paper">
                        @php
                            $coverFrame = $albumItem->frames->sortBy('urutan')->first();
                        @endphp
                        @include('public.components.media-frame', [
                            'media' => $coverFrame?->media,
                            'ratio' => '3/2',
                        ])
                    </div>

                    {{-- Name, type, date in small caps (concept/pages/gallery.md:60). --}}
                    <h2 class="mt-4 text-title leading-[1.1]">{{ $albumItem->namaTampil() }}</h2>
                    <p class="mt-2 text-[13px] uppercase tracking-[0.14em]">
                        {{ $albumItem->jenisTampil() ? tval($albumItem->jenisTampil()->label()) : '' }}
                    </p>
                    <p class="mt-1 text-[13px] uppercase tracking-[0.14em]">
                        {{ $tanggal($albumItem->tanggalTampil()) }}
                    </p>
                    <p class="mt-1 text-[13px] uppercase tracking-[0.14em] tabular-nums">
                        {{ $albumItem->frames->count() }} {{ tval($english['index.frames']) }}
                    </p>
                </a>
            </article>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if ($albums->hasPages())
        <nav aria-label="Navigasi halaman / Pagination" class="mt-12 flex justify-center gap-4">
            @if ($albums->onFirstPage())
                <span class="text-[13px] uppercase tracking-[0.14em]">←</span>
            @else
                <a href="{{ $albums->previousPageUrl() }}"
                   aria-label="Halaman sebelumnya / Previous page"
                   class="text-[13px] uppercase tracking-[0.14em] underline">←</a>
            @endif

            <span class="text-[13px] uppercase tracking-[0.14em]">
                {{ $albums->currentPage() }} / {{ $albums->lastPage() }}
            </span>

            @if ($albums->hasMorePages())
                <a href="{{ $albums->nextPageUrl() }}"
                   aria-label="Halaman berikutnya / Next page"
                   class="text-[13px] uppercase tracking-[0.14em] underline">→</a>
            @else
                <span class="text-[13px] uppercase tracking-[0.14em]">→</span>
            @endif
        </nav>
    @endif
@endif
