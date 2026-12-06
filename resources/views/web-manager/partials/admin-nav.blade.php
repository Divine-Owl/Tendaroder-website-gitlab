{{-- The Web Manager's tab row: the seven platform screens, in two labelled
     rows instead of one wrapping line.

     One row of seven links wrapped onto two rows and left "Audit" alone on a
     line of its own, which read as a broken menu rather than as a group. The
     split is the register's own vocabulary: the three screens that hold the
     site's *content* (media, content, accounts) and the four that hold its
     *platform* (settings, SEO, maintenance, audit).

     Each row is its own `nav` with its own accessible name, so the two groups
     are announced as two groups. The active link carries `aria-current="page"`
     — the absence of the state on the other links is the signal.

     Bilingual: every label is an `id`/`en` pair read through `tval()`, so the
     partial renders in the reader's language wherever it is included. The copy
     lives here rather than in one controller because the row is shared by
     every `/admin` screen.

     Usage: `@include('web-manager.partials.admin-nav')` — no data needed. --}}

@php
    $navCopy = [
        'contentRow' => ['id' => 'Konten', 'en' => 'Content'],
        'platformRow' => ['id' => 'Platform', 'en' => 'Platform'],
        'contentNav' => ['id' => 'Navigasi konten', 'en' => 'Content navigation'],
        'platformNav' => ['id' => 'Navigasi platform', 'en' => 'Platform navigation'],
    ];

    // Route, the route patterns that keep the link active on its sub-screens,
    // and the bilingual label. The order is the order the rows are read in.
    $navRows = [
        [
            'label' => $navCopy['contentRow'],
            'aria' => $navCopy['contentNav'],
            'links' => [
                [
                    'route' => 'admin.media.index',
                    'patterns' => ['admin.media.*'],
                    'label' => ['id' => 'Media', 'en' => 'Media'],
                ],
                [
                    'route' => 'admin.content.index',
                    'patterns' => ['admin.content.*'],
                    'label' => ['id' => 'Konten Situs', 'en' => 'Site content'],
                ],
                [
                    'route' => 'admin.users.index',
                    'patterns' => ['admin.users.*'],
                    'label' => ['id' => 'Pengguna', 'en' => 'Users'],
                ],
            ],
        ],
        [
            'label' => $navCopy['platformRow'],
            'aria' => $navCopy['platformNav'],
            'links' => [
                [
                    'route' => 'admin.site',
                    'patterns' => ['admin.site', 'admin.site.*'],
                    'label' => ['id' => 'Konfigurasi', 'en' => 'Settings'],
                ],
                [
                    'route' => 'admin.seo.index',
                    'patterns' => ['admin.seo.*'],
                    'label' => ['id' => 'SEO & Migrasi', 'en' => 'SEO & migration'],
                ],
                [
                    'route' => 'admin.maintenance.index',
                    'patterns' => ['admin.maintenance.*'],
                    'label' => ['id' => 'Pemeliharaan', 'en' => 'Maintenance'],
                ],
                [
                    'route' => 'admin.audit.index',
                    'patterns' => ['admin.audit.*'],
                    'label' => ['id' => 'Audit', 'en' => 'Audit'],
                ],
            ],
        ],
    ];
@endphp

<div class="flex flex-col gap-6">
    @foreach ($navRows as $row)
        <nav aria-label="{{ tval($row['aria']) }}" class="border-t border-hairline pt-4">
            <span class="dash-eyebrow">{{ tval($row['label']) }}</span>

            <ul class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                @foreach ($row['links'] as $link)
                    @php $tabActive = request()->routeIs(...$link['patterns']); @endphp

                    <li>
                        <a href="{{ route($link['route']) }}"
                           @if ($tabActive) aria-current="page" @endif
                           @class([
                               'inline-flex min-h-[44px] items-center justify-center px-4 py-2 text-[13px] uppercase tracking-[0.14em] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink',
                               $tabActive ? 'bg-ink text-ivory' : 'border border-ink',
                           ])>
                            {{ tval($link['label']) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endforeach
</div>
