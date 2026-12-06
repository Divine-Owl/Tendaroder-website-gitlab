<?php

namespace App\Http\Controllers\Reports\Data;

use App\Models\ApprovalSnapshot;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * The approval snapshots the Owner's reports read (concept/09-data-model.md:184-204).
 *
 * A snapshot is written once, at the Owner's approval, and never changed.
 * This class only reads them: it never freezes anything, so the Owner's
 * report is a reading of a decision that already happened rather than a
 * decision of its own.
 *
 * The operative snapshot of one entity is the latest row for it — the
 * greatest `(approved_at, id)` — among the rows approved at or before the
 * reading's `as_of` date. The cutoff is inclusive of its whole day, so an
 * approval at 23:59 on the chosen day is inside it.
 */
final class Snapshot
{
    /**
     * The latest snapshot per entity id for one entity type, at or before the
     * cutoff (null = no cutoff). Keyed by entity_id.
     *
     * @return array<int, ApprovalSnapshot>
     */
    public static function latestPerEntity(string $entityType, ?CarbonInterface $asOf): array
    {
        $query = ApprovalSnapshot::query()
            ->where('entity_type', $entityType)
            ->orderBy('approved_at')
            ->orderBy('id');

        if ($asOf !== null) {
            // The cutoff is inclusive of its whole day. The date is read back
            // into a fresh Carbon rather than the caller's instance, so the
            // reading never mutates what it was given.
            $query->where('approved_at', '<=', Carbon::parse($asOf->format('Y-m-d'))->endOfDay());
        }

        $latest = [];

        foreach ($query->get() as $snapshot) {
            // The rows arrive oldest first, so the last row written for an
            // entity is the operative one.
            $latest[$snapshot->entity_id] = $snapshot;
        }

        return $latest;
    }

    /**
     * The payload with the keys this report reads, defaulted.
     *
     * A missing key never throws: a snapshot written by an older deploy must
     * still render, with the default the reader expects rather than an error
     * page.
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function frozen(ApprovalSnapshot $snapshot, array $defaults): array
    {
        $payload = is_array($snapshot->data_frozen) ? $snapshot->data_frozen : [];

        $frozen = [];

        foreach ($defaults as $key => $default) {
            $frozen[$key] = $payload[$key] ?? $default;
        }

        return $frozen;
    }
}
