{{-- Primitive action control (concept/11-ui-visual-direction.md). Consolidates
     the `.btn` / `.btn-text` styles from app.css into one component.

     - `href`   optional → renders <a>, else <button>
     - `variant` primary | secondary | text (default secondary)
     - `active`  bool → adds `.is-active` (forces the .btn gradient fill);
                 on `text` it also adds the underline so an active text link
                 keeps the same cue it had as inline markup
     - `icon`    bool → renders the trailing caret (→); on `text` it uses the
                 `.caret` span so it fades in on hover
     - `type`    only used for <button>; defaults to submit
     - extra attributes (href excluded) merge onto the root element, so call
       sites can pass `aria-current`, `class`, `data-*`, etc. --}}
@props([
    'href' => null,
    'variant' => 'secondary',
    'active' => false,
    'icon' => false,
    'type' => 'submit',
    'ariaCurrent' => null,
])

@php
    $classes = match ($variant) {
        'primary' => 'btn btn-primary bg-brand-blue text-ivory border-brand-blue',
        'text' => 'btn-text',
        default => 'btn',
    };

    if ($active) {
        $classes .= ' is-active';
        if ($variant === 'text') {
            $classes .= ' underline';
        }
    }

    $attrs = $attributes->merge(['class' => $classes]);

    // Render aria-current only when a value is given — an empty attribute
    // on every non-active link is noise (merge, never string-build, so the
    // attribute is emitted properly escaped by Blade).
    if ($ariaCurrent !== null && $ariaCurrent !== '') {
        $attrs = $attrs->merge(['aria-current' => $ariaCurrent]);
    }
@endphp

@if ($href)
    <a {{ $attrs }} href="{{ $href }}">
        {{ $slot }}
        @if ($icon)
            <span @class(['caret' => $variant === 'text']) aria-hidden="true">→</span>
        @endif
    </a>
@else
    <button {{ $attrs }} type="{{ $type }}">
        {{ $slot }}
        @if ($icon)
            <span @class(['caret' => $variant === 'text']) aria-hidden="true">→</span>
        @endif
    </button>
@endif
