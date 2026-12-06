{{-- The before/after payload of one audit row (R16).

     A native `<details>` element — no JavaScript — opening a `<dl>` of the
     payload's own key/value rows. The keys are the audit vocabulary's field
     names, verbatim: translating them would drift from what the other phases
     write. A scalar is text, a null and an empty array are an em dash, and
     an array or an object is JSON.

     A payload may hold a credential — the account actions' payloads are the
     one place such a value can reach a rendered page — so a `password` or a
     `secret` key renders as an em dash and never as its stored value.

     The caller passes the payload array, or null for a row that carries
     none. --}}

@php
    $payload = is_array($values) ? $values : null;
@endphp

@if ($payload === null || $payload === [])
    {{-- No payload at all: the cell says so rather than opening an empty
         disclosure. --}}
    <span>—</span>
@else
    <details>
        <summary class="cursor-pointer text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'View values' : 'Lihat nilai' }}</summary>

        <dl class="mt-2">
            @foreach ($payload as $key => $value)
                @php
                    $name = strtolower((string) $key);

                    // A credential is never rendered: the key is enough to
                    // say that the field changed.
                    $credential = str_contains($name, 'password') || str_contains($name, 'secret');

                    $rendered = match (true) {
                        $credential => '—',
                        $value === null => '—',
                        is_array($value) => $value === []
                            ? '—'
                            : (json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—'),
                        is_object($value) => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—',
                        is_bool($value) => $value ? 'true' : 'false',
                        default => (string) $value,
                    };
                @endphp
                <dt class="text-[13px]">{{ $key }}</dt>
                <dd class="text-[13px]">{{ $rendered }}</dd>
            @endforeach
        </dl>
    </details>
@endif
