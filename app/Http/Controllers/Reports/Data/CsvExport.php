<?php

namespace App\Http\Controllers\Reports\Data;

use App\Budget\BudgetSummary;
use App\Models\ApprovalSnapshot;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The CSV export of a report (concept/08-reports-audit.md:28-34,
 * concept/pages/reports.md:63-70).
 *
 * One file holds one table, so the vendor report has two exports: the
 * register and the relations. The file is semicolon-delimited and carries a
 * UTF-8 BOM, because Indonesian Excel's list separator is `;` and the BOM
 * keeps the accented names and the bare numbers intact.
 *
 * A cell's display form and its data form differ in exactly three places:
 * the date is `Y-m-d`, the money is a bare integer and the percentage is
 * the screen's own number without its `%`. Everything else is the screen's
 * own Indonesian text, and a cell the screen renders as `—` is an empty
 * cell: a spreadsheet must read "no number" as blank, never as zero.
 *
 * The rows are read from the same builders the screens read, so an export
 * cannot drift from the screen it was exported from.
 */
final class CsvExport
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<string>>  $rows
     */
    private function __construct(
        public readonly string $filename,
        public readonly array $headers,
        public readonly iterable $rows,
        public readonly int $count,
    ) {}

    /**
     * The event report's export: the live events of the filtered set.
     */
    public static function event(EventReport $report): self
    {
        $query = $report->query();

        return new self(
            filename: self::filename('laporan-event'),
            headers: ['ID', 'Nama', 'Tanggal', 'Lokasi', 'Status'],
            rows: self::eventRows($query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The vendor register's export: the directory of the vendors.
     */
    public static function vendorRegister(VendorReport $report): self
    {
        $query = $report->vendorsQuery();

        return new self(
            filename: self::filename('laporan-vendor'),
            headers: ['ID', 'Nama', 'Jenis Layanan', 'Alamat', 'Kontak', 'Status'],
            rows: self::vendorRows($query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The vendor relations' export: which vendor was used on which event.
     */
    public static function vendorRelations(VendorReport $report): self
    {
        $query = $report->relationsQuery();

        return new self(
            filename: self::filename('laporan-vendor-relasi'),
            headers: ['Vendor', 'Jenis Layanan', 'Event', 'Kebutuhan', 'Status'],
            rows: self::relationRows($query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The budgeting report's export: the live budget lines.
     */
    public static function budgeting(BudgetingReport $report): self
    {
        $query = $report->query();

        return new self(
            filename: self::filename('laporan-budgeting'),
            headers: ['Event', 'Kategori Biaya', 'Anggaran', 'Realisasi', 'Sisa', 'Persentase', 'Status Batas'],
            rows: self::budgetRows($report, $query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The Owner's event export: the live reading, the live one.
     */
    public static function ownerEvent(EventReport $report, ?string $asOf = null): self
    {
        $query = $report->query();

        return new self(
            filename: self::filename('laporan-owner-event', $asOf),
            headers: ['ID', 'Nama', 'Tanggal', 'Lokasi', 'Status'],
            rows: self::eventRows($query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The Owner's vendor register export.
     *
     * The register is the live one for the Owner too — a contact number is
     * not frozen (R8) — so it is the operational reading, byte for byte the
     * same file as the operational export.
     */
    public static function ownerVendorRegister(VendorReport $report, ?string $asOf = null): self
    {
        $query = $report->vendorsQuery();

        return new self(
            filename: self::filename('laporan-owner-vendor', $asOf),
            headers: ['ID', 'Nama', 'Jenis Layanan', 'Alamat', 'Kontak', 'Status'],
            rows: self::vendorRows($query),
            count: (clone $query)->reorder()->count(),
        );
    }

    /**
     * The Owner's relations export: the frozen cooperation, with the
     * variance beside it.
     */
    public static function ownerVendorRelations(OwnerVendorReport $report, ?string $asOf = null): self
    {
        $rows = $report->frozenRelations();

        return new self(
            filename: self::filename('laporan-owner-vendor-relasi', $asOf),
            headers: ['Vendor', 'Jenis Layanan', 'Event', 'Kebutuhan', 'Status', 'Selisih'],
            rows: self::ownerRelationRows($report, $rows),
            count: count($rows),
        );
    }

    /**
     * The Owner's budgeting export: the frozen figures, with the variance
     * beside them.
     */
    public static function ownerBudgeting(OwnerBudgetReport $report, ?string $asOf = null): self
    {
        $rows = $report->frozenRows();

        return new self(
            filename: self::filename('laporan-owner-budgeting', $asOf),
            headers: [
                'Event', 'Kategori Biaya', 'Anggaran', 'Realisasi', 'Sisa', 'Persentase', 'Status Batas', 'Selisih',
            ],
            rows: self::ownerBudgetRows($report, $rows),
            count: count($rows),
        );
    }

    /**
     * The file itself: the BOM, the header row, then every data row.
     *
     * The escape argument is the empty string, which disables the backslash
     * escape: a quote is doubled and a `;` inside a cell is enclosed rather
     * than splitting the row.
     */
    public function response(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'wb');

            // The BOM: without it Indonesian Excel reads the file in the
            // local code page and the accented names are lost.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $this->headers, ';', '"', '');

            foreach ($this->rows as $row) {
                fputcsv($out, array_map([self::class, 'guard'], $row), ';', '"', '');
            }

            fclose($out);
        }, $this->filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * The file's name: the report, the export's own day, and the cutoff
     * when the reading has one.
     *
     * The name is ASCII and hyphenated: it is a file name, not a sentence.
     */
    private static function filename(string $base, ?string $asOf = null): string
    {
        $name = $base.'-'.now()->format('Y-m-d');

        if ($asOf !== null) {
            $name .= '-per-'.$asOf;
        }

        return $name.'.csv';
    }

    /**
     * The event rows.
     *
     * The query has no relation to eager load, so it is read with a cursor:
     * one row at a time, without holding the set in memory.
     *
     * @return \Generator<int, list<string>>
     */
    private static function eventRows(Builder $query): \Generator
    {
        foreach ($query->cursor() as $event) {
            yield [
                (string) $event->id,
                $event->nama_event,
                $event->tanggal_event->format('Y-m-d'),
                $event->lokasi,
                tval($event->status_event->label()),
            ];
        }
    }

    /**
     * The vendor register's rows.
     *
     * @return \Generator<int, list<string>>
     */
    private static function vendorRows(Builder $query): \Generator
    {
        foreach ($query->cursor() as $vendor) {
            yield [
                (string) $vendor->id,
                $vendor->nama_vendor,
                $vendor->jenis_vendor,
                $vendor->alamat,
                $vendor->kontak,
                tval($vendor->status_vendor->label()),
            ];
        }
    }

    /**
     * The relations' rows.
     *
     * The query eager loads the vendor, the need and the event, so it is
     * read in chunks rather than with a cursor: a cursor cannot eager load
     * a relation, and a row at a time would ask the database once per row.
     *
     * @return \Generator<int, list<string>>
     */
    private static function relationRows(Builder $query): \Generator
    {
        foreach ($query->lazy() as $relation) {
            yield [
                $relation->vendor->nama_vendor,
                $relation->vendor->jenis_vendor,
                $relation->event->nama_event,
                $relation->need->nama_kebutuhan,
                tval($relation->status_vendor->label()),
            ];
        }
    }

    /**
     * The budget lines' rows, with the figures the budget module's own
     * arithmetic gives.
     *
     * @return \Generator<int, list<string>>
     */
    private static function budgetRows(BudgetingReport $report, Builder $query): \Generator
    {
        foreach ($query->lazy() as $line) {
            $figures = $report->line($line);

            yield [
                $line->event->nama_event,
                $line->kategori_biaya,
                (string) $figures['anggaran'],
                (string) $figures['realisasi'],
                (string) $figures['sisa'],
                self::percent($figures['tenths']),
                tval($figures['batas']->label()),
            ];
        }
    }

    /**
     * The Owner's frozen cooperation rows, with the status variance.
     *
     * @param  list<ApprovalSnapshot>  $rows
     * @return \Generator<int, list<string>>
     */
    private static function ownerRelationRows(OwnerVendorReport $report, array $rows): \Generator
    {
        foreach ($rows as $snapshot) {
            $frozen = $report->relation($snapshot);

            yield [
                $frozen['vendor'],
                $frozen['jenis'],
                $frozen['event'],
                $frozen['kebutuhan'],
                tval($frozen['status']->label()),
                // The variance of a status is a status, not a number: the
                // live one follows the frozen one, and an unchanged row has
                // no variance at all.
                $frozen['live_status'] === null
                    ? ''
                    : tval($frozen['status']->label()).' → '.tval($frozen['live_status']->label()),
            ];
        }
    }

    /**
     * The Owner's frozen budget rows, with the signed variance.
     *
     * @param  list<ApprovalSnapshot>  $rows
     * @return \Generator<int, list<string>>
     */
    private static function ownerBudgetRows(OwnerBudgetReport $report, array $rows): \Generator
    {
        foreach ($rows as $snapshot) {
            $line = $report->line($snapshot);

            yield [
                $line['nama_event'],
                $line['kategori_biaya'],
                (string) $line['anggaran'],
                (string) $line['realisasi'],
                (string) $line['sisa'],
                self::percent($line['tenths']),
                tval($line['batas']->label()),
                self::signed($line['selisih']),
            ];
        }
    }

    /**
     * Neutralise a cell against spreadsheet formula injection.
     *
     * A text cell that begins with `=`, `+`, `-`, `@`, a tab or a carriage
     * return is prefixed with a single quote, so a spreadsheet reads it as
     * text instead of executing it as a formula. Figures and percentages —
     * bare integers — are never touched, and an empty cell stays blank.
     */
    private static function guard(string $cell): string
    {
        // A bare figure, optionally signed (a negative remainder, or the
        // variance's explicit `+`), is a number and is never guarded.
        if ($cell === '' || preg_match('/^[+-]?\d+$/', $cell)) {
            return $cell;
        }

        if (preg_match('/^[=+\-@\t\r]/', $cell)) {
            return "'".$cell;
        }

        return $cell;
    }

    /**
     * The percentage cell: the screen's own number without its `%`.
     *
     * The formatter is the budget module's, so the file cannot disagree
     * with the screen about what 85% means. A line with no budget has no
     * percentage, and an empty cell is its honest form.
     */
    private static function percent(?int $tenths): string
    {
        if ($tenths === null) {
            return '';
        }

        return rtrim(BudgetSummary::formatPercent($tenths), '%');
    }

    /**
     * The variance cell: a signed bare integer, or an empty cell for a
     * deactivated line, which has no live figure to subtract from.
     */
    private static function signed(?int $amount): string
    {
        if ($amount === null) {
            return '';
        }

        if ($amount === 0) {
            return '0';
        }

        return ($amount > 0 ? '+' : '').$amount;
    }
}
