{{-- The footer (concept/11-ui-visual-direction.md:227): the ink ground, the
     brand line in the italic display role, then the small-caps links. The
     links are the nine the specification lists whose routes exist at this
     commit — Consultation and Pesan arrive with their own routes.

     The contact line carries the email, never the phone number: the number
     belongs to a contact block or a CTA, and the service-area pages forbid
     it everywhere else (concept/pages/areas.md:87-88). --}}
<footer data-section="footer" class="bg-footer-ground text-footer-text">
    <div class="mx-auto w-full max-w-7xl px-6 py-16">
        <p class="font-display text-section-sm italic leading-[1.02] tracking-[-0.02em] md:text-statement">
            {{ tval($english['footer.tagline']) }}
        </p>

        <ul class="mt-12 flex flex-wrap gap-x-8 gap-y-3 border-t border-footer-text/20 pt-8">
            @foreach ($site['footer'] as $item)
                <li>
                    {{-- Footer links are never page-current: the underline is a
                         hover/focus affordance, not a permanent rule. --}}
                    <a href="{{ route($item['route']) }}" class="inline-flex min-h-[44px] items-center text-[13px] uppercase tracking-[0.14em] hover:underline focus-visible:underline focus-visible:outline-2 focus-visible:outline-footer-text focus-visible:outline-offset-2">
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <p class="mt-8 text-[13px] uppercase tracking-[0.14em] text-footer-text/80">
            <a href="mailto:{{ $site['email'] }}" class="inline-flex min-h-[44px] max-w-full items-center [overflow-wrap:anywhere] hover:underline focus-visible:underline focus-visible:outline-2 focus-visible:outline-footer-text focus-visible:outline-offset-2">{{ $site['email'] }}</a>
        </p>

        @if (! empty($site['alamat']))
            <p class="mt-2 text-base text-footer-text/80">
                {{ $site['alamat'] }}
            </p>
        @endif
    </div>
</footer>
