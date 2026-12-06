<?php

namespace App\Http\Controllers\Reports\Data;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

/**
 * The audit log screen's filters, resolved from the query string.
 *
 * Every value is lenient: a crafted `?actor=abc`, `?entity[]=x`,
 * `?action=wat` or `?from=kemarin` leaves its filter off instead of raising
 * an error, so the log always renders (the master plan's R19). The filters
 * live in the URL and nowhere else, so the screen and its pagination cannot
 * disagree about what is being shown.
 *
 * The two closed lists are the model's own: the filter enumerates the whole
 * vocabulary the audit log holds, never a part of it.
 */
final readonly class AuditLogFilters
{
    public function __construct(
        public ?int $actor = null,
        public ?string $entity = null,
        public ?string $action = null,
        public ?string $from = null,
        public ?string $to = null,
    ) {}

    /**
     * The filters the query string carries.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            actor: self::positiveInt($request->query('actor')),
            entity: self::closedList($request->query('entity'), AuditLog::ENTITIES),
            action: self::closedList($request->query('action'), AuditLog::ACTIONS),
            from: self::date($request->query('from')),
            to: self::date($request->query('to')),
        );
    }

    /**
     * The parameter set every link on the screen carries.
     *
     * The nulls and the empty strings are dropped: an unset filter must not
     * appear in the URL as an empty parameter.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function toQueryString(array $overrides = []): array
    {
        $parameters = [
            'actor' => $this->actor,
            'entity' => $this->entity,
            'action' => $this->action,
            'from' => $this->from,
            'to' => $this->to,
        ];

        return array_filter(
            array_merge($parameters, $overrides),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );
    }

    /**
     * Whether any filter is set.
     *
     * The empty state reads this: a log that holds nothing at all says one
     * thing, and a log whose filter matched nothing says the other.
     */
    public function isActive(): bool
    {
        return $this->actor !== null
            || $this->entity !== null
            || $this->action !== null
            || $this->from !== null
            || $this->to !== null;
    }

    /**
     * A positive whole number, or null.
     *
     * `?actor=0`, `?actor=-3` and `?actor[]=1` are no value: a crafted query
     * string must not narrow the log by accident.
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
     * A value of a closed list, or null.
     *
     * A value that is not a string — `?entity[]=x` — is no value at all, and
     * a value outside the list is no value either: the filter is off rather
     * than the screen in error.
     *
     * @param  list<string>  $allowed
     */
    private static function closedList(mixed $value, array $allowed): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        return in_array($value, $allowed, true) ? $value : null;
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
