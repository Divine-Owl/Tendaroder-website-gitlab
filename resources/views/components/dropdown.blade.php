{{-- Compact hover-reveal menu (desktop). A text trigger with a caret, and a
     hairline-bordered panel revealed by pointer intent or keyboard focus.

     Desktop (`md`+): the panel is absolute under the trigger. The triggers sit
     side by side, and each panel is wider than its trigger, so a pointer
     travelling from one trigger to an item in its panel passes over the
     neighbouring trigger — revealing on raw `:hover` handed the menu to that
     neighbour mid-journey and made the menu unusable. The panel therefore
     follows an intent delay owned by app.js (`data-open`): it opens after the
     pointer settles and survives a short grace period on the way out. Browsers
     without JS fall back to plain `:hover` (see the unlayered rule in app.css).
     On smaller screens this component is hidden (the header uses the hamburger
     drawer there).

     Props:
       - label: trigger text
       - active: bool — underline the trigger (use for the parent of the
         current page)
       - align: 'left' (default) | 'right' — panel alignment
     Items are passed through the slot; each carries its own 44px target.

     Disclosure state: the CSS hover / focus-within reveal stays the whole
     no-JS behaviour. `aria-expanded` starts `false` and app.js mirrors the
     focus-within state onto it, so the trigger never lies to assistive
     technology about whether the panel is showing. --}}
@props([
    'label' => '',
    'active' => false,
    'align' => 'left',
])

@php
    $panelId = 'menu-'.\Illuminate\Support\Str::slug($label ?: 'items');
@endphp

<div {{ $attributes->merge(['class' => 'group relative']) }} data-dropdown>
    <button
        type="button"
        aria-controls="{{ $panelId }}"
        aria-expanded="false"
        class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 text-[13px] uppercase tracking-[0.14em] motion-safe:transition-colors motion-safe:duration-200 motion-safe:ease-out hover:text-brand-blue focus-visible:text-brand-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink @if ($active) text-brand-blue @endif">
        <span>{{ $label }}</span>
        <span aria-hidden="true" class="block h-[6px] w-[6px] rotate-45 border-b-2 border-r-2 border-current motion-safe:transition-transform motion-safe:duration-200 group-data-[open=true]:rotate-[225deg] group-focus-within:rotate-[225deg]"></span>
    </button>

    <div
        id="{{ $panelId }}"
        data-panel
        @class([
            // Closed: invisible AND untouchable. A faded-only panel stays
            // hit-testable, and because each panel is wider than its trigger,
            // the closed panel of the NEXT group sits over this one — moving
            // the pointer down to an item handed the hover to the neighbour
            // and the menu switched under the cursor. `invisible` removes it
            // from hit testing; `pointer-events-none` keeps it inert during
            // the fade.
            //
            // Keyboard still works: focusing the trigger matches
            // `group-focus-within`, which reveals the panel, and only then do
            // its links enter the tab order.
            'invisible pointer-events-none z-40 w-full flex-col border border-hairline bg-ivory py-1 opacity-0',
            'group-data-[open=true]:visible group-data-[open=true]:pointer-events-auto group-data-[open=true]:opacity-100',
            'group-focus-within:visible group-focus-within:pointer-events-auto group-focus-within:opacity-100',
            'motion-safe:transition-opacity motion-safe:duration-200 motion-safe:ease-out',
            'md:absolute md:top-full md:mt-0 md:w-max md:min-w-full md:pt-2 md:-mt-2',
            'md:left-0' => $align === 'left',
            'md:right-0 md:left-auto' => $align === 'right',
        ])>
        {{ $slot }}
    </div>
</div>
