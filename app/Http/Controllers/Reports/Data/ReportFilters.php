<?php

namespace App\Http\Controllers\Reports\Data;

use App\Enums\EventStatus;
use App\Enums\VendorStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * The report screen's filters, resolved from the query string.
 *
 * Every value is lenient: a crafted `?status=wat`, `?event[]=1` or
 * `?from=2026-02-31` leaves its filter off instead of raising an error, so
 * a render always survives its query string (the master plan's R19). The
 * filters live in the URL and nowhere else, so the screen, the print view
 * and the CSV cannot disagree about what is being shown.
 *
 * One object carries every report's filters; only the ones the requested
 * report owns are set, and the rest stay null.
 */
final readonly class ReportFilters
{
    /**
     * The longest text a filter accepts.
     *
     * The column it is matched against is 255 characters wide, so a longer
     * term can never match more than its first 255.
     */
    private const MAX_TEXT_LENGTH = 255;

    public function __construct(
        public string $report,
        public ?EventStatus $status = null,
        public ?string $from = null,
        public ?string $to = null,
        public ?string $jenis = null,
        public ?VendorStatus $status_vendor = null,
        public ?int $event = null,
        public ?string $kategori = null,
        public ?int $page = null,
        public ?int $relasi_page = null,
    ) {}

    /**
     * The filters the requested report owns, read from the query string.
     *
     * The report's own parameters are the only ones read: the event report
     * has no `event` filter, so a crafted `?event=…` cannot narrow it.
     */
    public static function fromRequest(string $report, Request $request): self
    {
        $page = self::positiveInt($request->query('page'));

        return match ($report) {
            'event' => new self(
                report: $report,
                page: $page,
                status: self::eventStatus($request->query('status')),
                from: self::date($request->query('from')),
                to: self::date($request->query('to')),
            ),
            'vendor' => new self(
                report: $report,
                page: $page,
                relasi_page: self::positiveInt($request->query('relasi_page')),
                jenis: self::text($request->query('jenis')),
                status_vendor: self::vendorStatus($request->query('status_vendor')),
                event: self::positiveInt($request->query('event')),
            ),
            'budgeting' => new self(
                report: $report,
                page: $page,
                event: self::positiveInt($request->query('event')),
                kategori: self::text($request->query('kategori')),
            ),
            default => new self(report: $report, page: $page),
        };
    }

    /**
     * The parameter set every link on the screen carries.
     *
     * The report key and the filters travel with the pagination links, so a
     * visitor who narrowed the report does not land on page 2 of the
     * unfiltered one. The nulls and the empty strings are dropped: an unset
     * filter must not appear in the URL as an empty parameter.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function toQueryString(array $overrides = []): array
    {
        $parameters = [
            'report' => $this->report,
            'status' => $this->status?->value,
            'from' => $this->from,
            'to' => $this->to,
            'jenis' => $this->jenis,
            'status_vendor' => $this->status_vendor?->value,
            'event' => $this->event,
            'kategori' => $this->kategori,
            'page' => $this->page,
            'relasi_page' => $this->relasi_page,
        ];

        return array_filter(
            array_merge($parameters, $overrides),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );
    }

    /**
     * Whether any filter is set.
     *
     * The empty state reads this: a report whose filter matched nothing
     * says so, and a report that holds nothing at all says the other thing.
     */
    public function isFiltered(): bool
    {
        return $this->status !== null
            || $this->from !== null
            || $this->to !== null
            || $this->jenis !== null
            || $this->status_vendor !== null
            || $this->event !== null
            || $this->kategori !== null;
    }

    /**
     * A trimmed text filter, or null.
     *
     * A value that is not a string — `?jenis[]=…` — is no filter at all,
     * and an empty one is no filter either.
     */
    private static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : Str::substr($trimmed, 0, self::MAX_TEXT_LENGTH);
    }

    /**
     * A positive whole number, or null.
     *
     * `?page=0`, `?page=-3` and `?event[]=1` are no value: a crafted query
     * string must not narrow the report by accident.
     */
    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        $number = (int) $value;

        return $number >= 1 ? $number : null;
    }

    /**
     * The event status the query string names, or null.
     *
     * `tryFrom` resolves a known status and yields null for anything else,
     * so a crafted `?status=wat` widens the report instead of failing it.
     */
    private static function eventStatus(mixed $value): ?EventStatus
    {
        return is_string($value) ? EventStatus::tryFrom($value) : null;
    }

    /**
     * The vendor status the query string names, or null.
     *
     * This is the vendor record's own two-state vocabulary, not the
     * relation's three-state one: the two columns share a name and are two
     * different facts.
     */
    private static function vendorStatus(mixed $value): ?VendorStatus
    {
        return is_string($value) ? VendorStatus::tryFrom($value) : null;
    }

    /**
     * A `Y-m-d` date that is a real day, or null.
     *
     * The shape is what an `<input type="date">` submits, and the calendar
     * check refuses `2026-02-31`: a parsed date that does not read back as
     * it was written is not the day that was asked for.
     */
    private static function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (Throwable) {
            return null;
        }

        return $date !== null && $date->format('Y-m-d') === $value ? $value : null;
    }
}
