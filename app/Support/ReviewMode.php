<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

/**
 * The redacted review mode — the Web Manager's read of the Owner, the
 * Staff/Manager and the Client dashboards.
 *
 * **Automatic by role, never a toggle.** The mode is on exactly when the
 * signed-in account is `Role::WebManager`; there is no query parameter, no
 * extra route and no header that turns it off. The controllers read
 * `active()`/`for()` before they query and hand the view a redacted payload,
 * so the unredacted rows never reach the blade at all — nothing here is
 * hidden with CSS, and no screen rests on `display: none`.
 *
 * The contract the redaction keeps (see `concept/02-roles-permissions.md`):
 *
 * - **Names** — events, vendors, clients, categories, requested items — are
 *   replaced by deterministic labels (`Event A`, `Vendor B`, …) through
 *   `label()`/`labelFor()`. The registry is per request and keyed by the
 *   original value, so the same row keeps the same label in every block of
 *   the page and the layout still reads.
 * - **Money** is masked by `money()` — `Rp ••••••`, or `—` when there is no
 *   figure. The controllers hand that same call to the view as its `rupiah`
 *   formatter (`'rupiah' => fn (?int $amount) => ReviewMode::money($amount)`)
 *   and pass `format="masked"` to the chart components, so every printed
 *   amount — visible text, `aria-label`, a chart's `<details>` fallback table
 *   — goes through the one masked formatter. A row whose amount drives a
 *   bar's *length* keeps its integer: the geometry is a proportion, and a
 *   proportion reveals no identity.
 * - **Percentages, counts, statuses and dates are kept.** A bar chart with no
 *   proportions is useless for UI review, and a percentage of a budget names
 *   nobody.
 *
 * One class, one home: this file is the documented choice over
 * `app/Dashboard/Redactor.php` because the mode is not an aggregate — it is a
 * cross-screen guard, and `app/Support` is where the shared guards live
 * (`Rupiah`, `Tanggal`, the notice bags).
 */
final class ReviewMode
{
    /**
     * What a masked amount prints as — the same six marks everywhere.
     */
    public const MONEY_MASK = 'Rp ••••••';

    /**
     * What an absent amount prints as, exactly as the screens already do.
     */
    public const EMPTY = '—';

    /**
     * The label registry of one request: kind => [original value => label].
     *
     * @var array<string, array<string, string>>
     */
    private array $labels = [];

    /**
     * True only for the Web Manager: the one role the mode exists for.
     *
     * A real Owner, Staff, Manager or Client keeps their page unchanged; a
     * guest never gets this far (the routes and the guards answer first).
     */
    public static function active(?User $user): bool
    {
        return $user !== null && $user->role() === Role::WebManager;
    }

    /**
     * The redactor for this request, or `null` when the mode is off.
     *
     * The controllers branch on this once: `null` is "render the real page",
     * and a redactor is "redact, then render the same page".
     */
    public static function for(?User $user): ?self
    {
        return self::active($user) ? new self : null;
    }

    /**
     * The deterministic label of the index-th row of a kind: `Event A`,
     * `Vendor B`, … The index is one-based.
     *
     * Past `Z` the letters continue the way a spreadsheet's columns do —
     * `AA`, `AB`, …, `ZZ`, `AAA` — so a long register still gets a stable,
     * readable label for every row.
     */
    public static function label(string $kind, int $index): string
    {
        $index = max(1, $index);
        $letters = '';

        while ($index > 0) {
            $index--;
            $letters = chr(65 + $index % 26).$letters;
            $index = intdiv($index, 26);
        }

        return trim($kind).' '.$letters;
    }

    /**
     * The masked form of an amount, or `—` when there is no figure.
     */
    public static function money(?int $amount): string
    {
        return $amount === null ? self::EMPTY : self::MONEY_MASK;
    }

    /**
     * The label of one value of a kind, assigned on first sight and kept for
     * the rest of the request.
     *
     * The registry is what makes the page coherent: the event that is
     * `Event A` in the plan-against-spending block is the same `Event A` in
     * the exceptions list, because both asked this method about the same
     * original name.
     */
    public function labelFor(string $kind, ?string $value): string
    {
        $value ??= '';

        $this->labels[$kind] ??= [];

        if (! array_key_exists($value, $this->labels[$kind])) {
            $this->labels[$kind][$value] = self::label($kind, count($this->labels[$kind]) + 1);
        }

        return $this->labels[$kind][$value];
    }

    /**
     * Redact a list of rows in one call: every field named in `$fields` is
     * replaced by the label of its kind (`['name' => 'Event']`), or by the
     * masked amount when the kind is `self::MONEY_MASK`'s `'money'` sentinel.
     *
     * One call per block, so no controller hand-walks a row and forgets a
     * column. Rows whose amounts feed a bar's geometry are redacted for their
     * names only and print through the masked `rupiah` formatter instead.
     *
     * @param  array<array-key, array<string, mixed>>  $rows
     * @param  array<string, string>  $fields  field => kind
     * @return array<array-key, array<string, mixed>>
     */
    public function redactRows(array $rows, array $fields): array
    {
        $redacted = [];

        foreach ($rows as $key => $row) {
            foreach ($fields as $field => $kind) {
                if (! array_key_exists($field, $row)) {
                    continue;
                }

                $row[$field] = $kind === 'money'
                    ? (is_numeric($row[$field]) ? self::money((int) $row[$field]) : self::EMPTY)
                    : $this->labelFor($kind, $row[$field] === null ? null : (string) $row[$field]);
            }

            $redacted[$key] = $row;
        }

        return $redacted;
    }
}
