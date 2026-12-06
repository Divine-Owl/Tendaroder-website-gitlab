{{-- Native radio with a token accent and a 44px hit area (the label wraps the
     input). Kernel stays visible; rounded-full per native radio affordance —
     the 0px radii rule governs boxes/chips, not native form widgets like a
     radio dot. Same shape as `checkbox`.

     - `name`, `value` input name/value
     - `checked` bool
     - `label` visible label text
     - `id` input id (matches the wrapping label's `for`)
     - `disabled` bool
     - extra attributes merge onto the input. --}}
@props([
    'name' => null,
    'value' => '1',
    'checked' => false,
    'label' => null,
    'id' => null,
    'disabled' => false,
])

@php
    $inputAttrs = $attributes->merge([
        'type' => 'radio',
        'name' => $name,
        'value' => $value,
        'id' => $id,
        'class' => 'accent-ink h-4 w-4 border-hairline',
    ]);
    if ($disabled) {
        $inputAttrs = $inputAttrs->merge(['disabled' => true]);
    }
@endphp

<label for="{{ $id }}" class="flex min-h-[44px] cursor-pointer items-center gap-3">
    <input {{ $inputAttrs }} @checked($checked) />
    @if ($label)
        <span class="text-base">{{ $label }}</span>
    @endif
</label>
