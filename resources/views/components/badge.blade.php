{{-- Hairline status chip. Color is never the only signal: text always
     accompanies the tone. Small-caps, 0px radii, hairline border.

     - `label` visible text (falls back to the slot)
     - `tone`  neutral | forest | rust | ink
     - extra attributes merge onto the chip. --}}
@props([
    'label' => null,
    'tone' => 'neutral',
])

@php
    $border = match ($tone) {
        'forest' => 'border-forest text-forest',
        'rust' => 'border-rust text-rust',
        'ink' => 'border-ink text-ink',
        default => 'border-hairline text-ink-70',
    };
    $classes = 'inline-flex items-center border px-3 py-1.5 text-[13px] uppercase tracking-[0.14em] ' . $border;
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $label ?? $slot }}
</span>
