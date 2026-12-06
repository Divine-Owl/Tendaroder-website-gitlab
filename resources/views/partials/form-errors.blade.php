{{-- Actionable error summary (internal register contract: ivory/ink,
     hairlines, bilingual ID-first/EN, --rust for errors).
     Accepts Laravel's $errors (ViewErrorBag). Renders a rust-bordered block
     listing every offending field as an anchor to its control, so a failed
     submit gives one jump-list instead of a wall of messages.
     Anchor resolution: every field error element carries id="<slug>-error"
     (see the per-field blocks: slug is the field name with dots/dashes
     flattened), and the two grouped surfaces own one id for all of their
     rows — #izin_modul-error for the permission toggles, #items-error for the
     booking checklist. tabindex="-1" and data-error-summary let app.js move
     focus here after a submit, since a server-rendered role="alert" is not
     announced on its own. Renders only when errors exist. --}}
@if (isset($errors) && $errors->any())
    <div
        data-error-summary
        role="alert"
        tabindex="-1"
        class="mt-6 border border-rust bg-paper px-4 py-4 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
    >
        <p class="text-[13px] uppercase tracking-[0.14em] text-rust">Periksa isian berikut</p>
        <p class="mt-1 text-base text-rust">Check the following fields</p>
        <ul class="mt-3 list-disc pl-5">
            @foreach ($errors->getMessages() as $key => $messages)
                @php
                    $target = match (true) {
                        str_starts_with($key, 'izin_modul') => 'izin_modul-error',
                        str_starts_with($key, 'items.') => 'items-error',
                        default => preg_replace('/[^A-Za-z0-9_-]+/', '-', $key).'-error',
                    };
                @endphp
                @foreach ($messages as $message)
                    <li class="mt-1 text-sm text-rust">
                        <a
                            href="#{{ $target }}"
                            class="underline decoration-rust underline-offset-2 transition-colors hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rust"
                        >{{ $message }}</a>
                    </li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
