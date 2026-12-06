<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @class(['dark' => (string) request()->cookie('tendaroder-theme') === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title['id'] }} — {{ config('app.name') }}</title>

        {{-- The print view carries its own stylesheet: it renders with no
             `@vite` and no asset build, so it prints on the machine doing
             the printing even where the build is absent. The palette's hex
             values are copied verbatim from `resources/css/app.css:9-20`,
             and no shadow, gradient or radius appears anywhere
             (concept/11-ui-visual-direction.md:255-279). --}}
        <style>
            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                padding: 24px;
                background: #FAF9F6;
                color: #121212;
                font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                font-size: 13px;
                line-height: 1.5;
            }

            main {
                max-width: 180mm;
                margin: 0 auto;
            }

            h1 {
                margin: 0;
                font-size: 20px;
                font-weight: 500;
            }

            h2 {
                margin: 24px 0 0;
                font-size: 16px;
                font-weight: 500;
            }

            h3 {
                margin: 24px 0 0;
                font-size: 14px;
                font-weight: 500;
            }

            p {
                margin: 4px 0 0;
            }

            .subtitle,
            .meta,
            .note {
                color: #4A4741;
            }

            .chrome {
                margin: 0 0 24px;
                padding-bottom: 12px;
                border-bottom: 1px solid #E4E1DA;
            }

            .back-link {
                color: #121212;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.14em;
            }

            table {
                width: 100%;
                margin-top: 16px;
                border-collapse: collapse;
                text-align: left;
            }

            th {
                padding: 8px 0;
                border-bottom: 1px solid #E4E1DA;
                font-size: 11px;
                font-weight: 500;
                text-transform: uppercase;
                letter-spacing: 0.14em;
            }

            td {
                padding: 8px 0;
                border-bottom: 1px solid #E4E1DA;
                font-size: 13px;
                vertical-align: top;
            }

            .num {
                text-align: right;
                font-variant-numeric: tabular-nums;
            }

            .chip {
                display: inline-block;
                padding: 1px 8px;
                border: 1px solid #E4E1DA;
                font-size: 12px;
            }

            .double-rule {
                border-top: 3px double #E4E1DA;
            }

            .text-rust {
                color: #A6522C;
            }

            .text-forest {
                color: #22402F;
            }

            .text-ink-70 {
                color: #4A4741;
            }

            .summary {
                display: flex;
                flex-wrap: wrap;
                gap: 24px;
                margin-top: 16px;
            }

            .summary-cell {
                min-width: 96px;
            }

            .figure {
                display: block;
                font-size: 20px;
                font-variant-numeric: tabular-nums;
            }

            .caption {
                display: block;
                color: #4A4741;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.14em;
            }

            .export-control {
                display: inline-block;
                margin: 0 8px 8px 0;
                padding: 8px 12px;
                border: 1px solid #121212;
                color: #121212;
                font-size: 13px;
                text-decoration: none;
                text-transform: uppercase;
                letter-spacing: 0.14em;
            }

            .export-control span {
                display: block;
            }

            .export-control span + span {
                margin-top: 4px;
                color: #4A4741;
            }

            @media print {
                .no-print {
                    display: none;
                }

                @page {
                    size: A4;
                    margin: 15mm;
                }
            }
        </style>
    </head>
    <body>
        <main>
            @php
                // The print chrome's bilingual copy, one map for the whole
                // print view: a view never compares a message string.
                $printCopy = [
                    'back' => ['id' => 'Kembali ke laporan', 'en' => 'Back to the report'],
                    'no_filter' => ['id' => 'Tanpa filter.', 'en' => 'No filter.'],
                    'rows' => ['id' => 'baris', 'en' => 'rows'],
                    'pdf' => [
                        'id' => 'Simpan sebagai PDF melalui dialog cetak.',
                        'en' => 'Save as PDF from the print dialog.',
                    ],
                    'snapshot' => ['id' => 'Snapshot per {date}', 'en' => 'Snapshot as of {date}'],
                    'snapshot_latest' => ['id' => 'Snapshot terbaru', 'en' => 'Latest snapshot'],
                    'event_live' => [
                        'id' => 'Event tidak pernah dibekukan. Laporan ini membaca data terkini.',
                        'en' => 'Events are never frozen. This report reads live data.',
                    ],
                ];

                // The applied filters, as text: the printed page says what
                // narrowed the reading, so the sheet is never read apart
                // from its own context.
                $segments = [];

                if ($filters->status !== null) {
                    $segments[] = 'status '.tval($filters->status->label());
                }

                if ($filters->status_vendor !== null) {
                    $segments[] = 'status '.tval($filters->status_vendor->label());
                }

                if ($filters->jenis !== null) {
                    $segments[] = 'jenis '.$filters->jenis;
                }

                if ($filters->kategori !== null) {
                    $segments[] = 'kategori '.$filters->kategori;
                }

                if ($filters->event !== null) {
                    $segments[] = 'event '.($eventName ?? '—');
                }

                if ($filters->from !== null && $filters->to !== null) {
                    $segments[] = 'periode '.$filters->from.' – '.$filters->to;
                } elseif ($filters->from !== null) {
                    $segments[] = 'periode sejak '.$filters->from;
                } elseif ($filters->to !== null) {
                    $segments[] = 'periode sampai '.$filters->to;
                }
            @endphp

            {{-- The chrome is the reader's way back to the screen. It is
                 hidden in the print itself: a printed sheet has no
                 navigation. --}}
            <div class="chrome no-print">
                <a href="{{ $backUrl }}" class="back-link">{{ $printCopy['back']['id'] }} / {{ $printCopy['back']['en'] }}</a>

                {{-- The same three caps text buttons the screen carries
                     (concept/pages/reports.md:69-95), so a reader who opened
                     the print view can still take the CSV away. --}}
                @include('reports.partials.export-controls')
            </div>

            <h1>{{ $title['id'] }}{{ $pdf ? ' (PDF)' : '' }}</h1>
            <p class="subtitle">{{ $title['en'] }}{{ $pdf ? ' (PDF)' : '' }}</p>

            @if ($pdf)
                {{-- The PDF is the reader's own browser producing a file:
                     the server never writes one (the master plan's R11). --}}
                <p class="note">{{ $printCopy['pdf']['id'] }}</p>
                <p class="note">{{ $printCopy['pdf']['en'] }}</p>
            @endif

            @if ($segments === [])
                <p class="meta">{{ $printCopy['no_filter']['id'] }}</p>
                <p class="meta">{{ $printCopy['no_filter']['en'] }}</p>
            @else
                <p class="meta">Filter: {{ implode(' · ', $segments) }}</p>
            @endif

            <p class="meta">{{ $count }} {{ $printCopy['rows']['id'] }}</p>
            <p class="meta">{{ $count }} {{ $printCopy['rows']['en'] }}</p>

            @if ($owner)
                @if ($report === 'event')
                    {{-- An event is never frozen, so this reading is the
                         live one and the sheet says so (R7). --}}
                    <p class="note">{{ $printCopy['event_live']['id'] }}</p>
                    <p class="note">{{ $printCopy['event_live']['en'] }}</p>
                @elseif ($asOf !== null)
                    <p class="meta">{{ str_replace('{date}', $asOf, $printCopy['snapshot']['id']) }}</p>
                    <p class="meta">{{ str_replace('{date}', $asOf, $printCopy['snapshot']['en']) }}</p>
                @else
                    <p class="meta">{{ $printCopy['snapshot_latest']['id'] }}</p>
                    <p class="meta">{{ $printCopy['snapshot_latest']['en'] }}</p>
                @endif
            @endif

            @include($body)
        </main>
    </body>
</html>
