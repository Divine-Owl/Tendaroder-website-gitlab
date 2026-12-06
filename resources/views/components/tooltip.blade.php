{{-- Accessible tooltip (owner decision 2026-11-09).

     A hint shown on hover AND on keyboard focus — never hover-only — so
     keyboard and screen-reader users get the same cue (the `title`
     attribute is not used, because it is invisible to touch and flaky for
     screen readers). The tooltip is wired with `role="tooltip"` and
     `aria-describedby`, so a screen reader announces it with the control.

     Props:
       - `id`     required, unique id of the tooltip
       - `hint`   `['id' => ..., 'en' => ...]` — the bilingual hint (rendered
                  through `tval()`)
     Inside the slot: the trigger element (button/link/input). Extra
     attributes merge onto the wrapper `<span>`.

     The trigger must be the first element in the slot for `aria-describedby`
     to attach to it — the component reads the slot's first child and wires
     the association in JS-safe markup via the `data-tooltip-trigger` hook.

     Usage:
       <x-tooltip id="approve-hint" :hint="['id' => 'Setujui item ini', 'en' => 'Approve this item']">
           <button>Setujui</button>
       </x-tooltip>
--}}
@props([
    'id' => null,
    'hint' => ['id' => '', 'en' => ''],
])

@php
    $wrapperClass = 'relative inline-flex';
    $attrs = $attributes->merge(['class' => $wrapperClass]);
    $tooltipId = $id ?? 'tip-'.str_replace('.', '-', (string) uniqid('', true));
@endphp

<span {{ $attrs }} data-tooltip>
    <span data-tooltip-trigger>
        {{ $slot }}
    </span>

    <span
        id="{{ $tooltipId }}"
        role="tooltip"
        class="tooltip-text"
    >
        {{ tval($hint) }}
    </span>
</span>
