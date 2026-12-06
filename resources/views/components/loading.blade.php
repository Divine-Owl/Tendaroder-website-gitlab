{{-- Loading placeholder: a skeleton surface (`.skeleton` opacity pulse,
     rounded-none) for image frames and pending blocks, or a button-shaped
     skeleton for actions.

     - `as`     block | button
     - `height` CSS height (e.g. `300px`) — applied inline
     - `width`  CSS width (e.g. `320px`) — applied inline
     - extra attributes merge onto the root skeleton element. --}}
@props([
    'as' => 'block',
    'height' => null,
    'width' => null,
])

@php
    $style = '';
    if ($height !== null) {
        $style .= ' height: ' . $height . ';';
    }
    if ($width !== null) {
        $style .= ' width: ' . $width . ';';
    }
    $base = 'skeleton rounded-none';
@endphp

@if ($as === 'button')
    <span {{ $attributes->merge(['class' => $base . ' inline-block min-h-[44px]', 'style' => $style]) }}></span>
@else
    <div {{ $attributes->merge(['class' => $base . ' block', 'style' => $style]) }}></div>
@endif
