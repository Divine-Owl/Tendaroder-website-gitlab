{{-- The export controls of a report screen and of the print view.

     Three caps text buttons, never an icon menu
     (concept/pages/reports.md:69-95): the print view, the CSV file and —
     for the Owner alone — the PDF. Every one of them is a link, because
     every export route is a GET, and every link carries the current
     filters, so an export is the report the reader was looking at.

     The labels live here, in one map, so the two screens and the print
     chrome cannot disagree about what a button says. --}}

@php
    $copy = [
        'print' => ['id' => 'Cetak', 'en' => 'Print'],
        'csv' => ['id' => 'CSV', 'en' => 'CSV'],
        'csv_vendor' => ['id' => 'CSV Vendor', 'en' => 'CSV Vendor'],
        'csv_relations' => ['id' => 'CSV Relasi', 'en' => 'CSV Relations'],
        'pdf' => ['id' => 'PDF', 'en' => 'PDF'],
    ];
@endphp

<a href="{{ $printUrl }}" class="inline-flex min-h-[44px] items-center justify-center export-control border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
    <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['print']) }}</span>
</a>

@foreach ($csvUrls as $csv)
    <a href="{{ $csv['url'] }}" class="inline-flex min-h-[44px] items-center justify-center export-control border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy[$csv['label']]) }}</span>
    </a>
@endforeach

@if ($pdfUrl !== null)
    {{-- The PDF is the Owner's alone: the browser produces the file from
         the print view, and the server writes none. --}}
    <a href="{{ $pdfUrl }}" class="inline-flex min-h-[44px] items-center justify-center export-control border border-ink px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
        <span class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['pdf']) }}</span>
    </a>
@endif
