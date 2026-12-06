{{-- The internal status chip: a hairline box carrying its text — colour is
     never the only signal (concept/11-ui-visual-direction.md).

     Props:
       - `label` the status text
       - `tone`  `neutral` | `forest` | `rust` | `ink` (defaults to neutral,
                 black text)
     Extra attributes merge onto the chip. --}}

@props([
    'label' => null,
    'tone' => 'neutral',
])

@php
    $toneClass = match ($tone) {
        'forest' => 'text-forest',
        'rust' => 'text-rust',
        'ink' => 'text-ink',
        default => '',
    };
@endphp

<span {{ $attributes->merge(['class' => 'border border-hairline px-2 py-1 text-[13px] '.$toneClass]) }}>
    {{ $label }}
</span>
