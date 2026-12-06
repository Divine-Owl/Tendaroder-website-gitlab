{{-- The launchpad block shown at the top of every role dashboard (owner
     decision 2026-11-09): a one-line check on the legal documents plus a
     link into the role's help center. It is deliberately small and calm —
     a hairline-bordered strip, never a banner that shouts.

     Pass in:
       $legalPending  -> bool  (true when terms/privacy/license are not all published)
       $helpRoute     -> string (route name of the role's help index, or null)

     The strip renders only when at least one of the two is present. --}}
@php
    $launchpadItems = [];
    if (! empty($legalPending)) {
        $launchpadItems[] = [
            'href' => route('manager.legal.edit', 'terms'),
            'id' => 'Lengkapi dokumen legal sebelum rilis.',
            'en' => 'Complete the legal documents before launch.',
        ];
    }
    if (! empty($helpRoute)) {
        $launchpadItems[] = [
            'href' => route($helpRoute),
            'id' => 'Buka panduan peran Anda',
            'en' => 'Open your role guide',
        ];
    }
@endphp

@if ($launchpadItems !== [])
    <div class="mt-8 border-t border-hairline pt-6">
        <ul class="flex flex-wrap items-center gap-x-8 gap-y-3">
            @foreach ($launchpadItems as $item)
                <li>
                    <a href="{{ $item['href'] }}"
                       class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] underline decoration-hairline underline-offset-2 transition-colors hover:text-ink-70 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                        {{ tval(['id' => $item['id'], 'en' => $item['en']]) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
