<?php

namespace App\Http\Controllers\Reports\Data;

use App\Enums\Module;
use App\Models\User;
use InvalidArgumentException;

/**
 * The report keys, their modules, their titles, and the one place a key
 * becomes a reading.
 *
 * The registry is what keeps the screen's navigation honest: the tab list is
 * the keys this account may read, and the default is the first of them. The
 * capability is `User::moduleCapability()` — never a hardcoded role — so a
 * Staff account follows the toggles its Manager set and the Owner and the
 * Web Manager read every operational report.
 */
final class ReportRegistry
{
    /**
     * The report keys, in the order the screen lists them.
     *
     * @var list<string>
     */
    public const KEYS = ['event', 'vendor', 'budgeting'];

    /**
     * The module each report reads.
     *
     * @var array<string, Module>
     */
    private const MODULES = [
        'event' => Module::Event,
        'vendor' => Module::Vendor,
        'budgeting' => Module::Budgeting,
    ];

    /**
     * The bilingual title of each report.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const TITLES = [
        'event' => ['id' => 'Laporan Event', 'en' => 'Event report'],
        'vendor' => ['id' => 'Laporan Vendor', 'en' => 'Vendor report'],
        'budgeting' => ['id' => 'Laporan Anggaran', 'en' => 'Budgeting report'],
    ];

    /**
     * The module a report reads.
     *
     * An unknown key is refused rather than guessed: a report nobody may
     * read must not fall back to one somebody may.
     */
    public static function module(string $key): Module
    {
        return self::MODULES[$key] ?? throw new InvalidArgumentException("Unknown report key: {$key}");
    }

    /**
     * The bilingual title of a report.
     *
     * @return array{id: string, en: string}
     */
    public static function title(string $key): array
    {
        return self::TITLES[$key] ?? throw new InvalidArgumentException("Unknown report key: {$key}");
    }

    /**
     * The report keys this account may read, in the registry's order.
     *
     * @return list<string>
     */
    public static function readable(User $user): array
    {
        return array_values(array_filter(
            self::KEYS,
            static fn (string $key): bool => $user->moduleCapability(self::module($key), 'read'),
        ));
    }

    /**
     * The first report this account may read, or null.
     *
     * A null is the answer for an account that may read none of them: the
     * screen refuses it rather than showing an empty report.
     */
    public static function default(User $user): ?string
    {
        return self::readable($user)[0] ?? null;
    }

    /**
     * The reading a key names.
     *
     * The one place a key becomes a builder, so the screen, the print view
     * and the CSV cannot drift apart about what a report is.
     */
    public static function make(string $key, ReportFilters $filters): EventReport|VendorReport|BudgetingReport
    {
        return match ($key) {
            'event' => new EventReport($filters),
            'vendor' => new VendorReport($filters),
            'budgeting' => new BudgetingReport($filters),
            default => throw new InvalidArgumentException("Unknown report key: {$key}"),
        };
    }
}
