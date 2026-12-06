<?php

namespace App\Content;

use App\Enums\KontenStatus;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder;

/**
 * The union of the rows of the types the phase governs.
 *
 * The row is a proposal of one type — the workspace's list reads the row, the
 * queue reads the rows waiting for the decision — and the types live on
 * different tables, so the list is the union of the types. This class builds
 * the union (one select per type, keyed by `jenis_konten`) and the pending
 * one (the rows of the proposal flow).
 *
 * The types' own `title` and `summary` are the columns the map names, and the
 * owner's queue reads the pending rows. `status` and `penulis_id` are the
 * same on every table the types carry.
 */
final class ContentList
{
    /**
     * The status the rows of the proposal flow may sit in.
     */
    private const ALL_STATUSES = null;

    /**
     * The rows of the types — the union of the types.
     *
     * Each type has one of the sub-queries of the table they live on, and the
     * union carries the type (`jenis_konten`), the id, the title, the summary,
     * the status, the writer and the last update. The status filter narrows
     * the rows to the status of the proposal flow. The rows the delete soft-
     * removed do not settle there: the table that soft-deletes the row is
     * narrowed to the rows that still live.
     *
     * @param  string|null  $status  the status of the row, null for all
     * @param  string|null  $jenis  the type of the row, null for all
     */
    public static function query(?string $status = null, ?string $jenis = null): Builder
    {
        $queries = [];

        foreach (ContentType::proposed() as $type) {
            if ($jenis !== null && $jenis !== $type) {
                continue;
            }

            $queries[] = self::typeRowsQuery($type, $status);
        }

        $base = array_shift($queries);

        if ($base === null) {
            // No type holds a row: the map carries only placeholders. The
            // list is empty and the single table the count names is one that
            // always exists, so the pagination answers zero rather than the
            // model exploding.
            return \DB::table('audit_logs')->whereRaw('0 = 1');
        }

        foreach ($queries as $query) {
            $base = $base->unionAll($query);
        }

        return $base;
    }

    /**
     * The pending rows of the types: the queue of the proposal flow.
     */
    public static function pending(?string $jenis = null): Builder
    {
        return self::query(KontenStatus::Menunggu->value, $jenis);
    }

    /**
     * One sub-query of the type — the union columns.
     *
     * The union carries the columns the list reads: the type, the id, the
     * title, the summary, the status, the author and the last update.
     */
    private static function typeRowsQuery(string $type, ?string $status = null): Builder
    {
        $entry = ContentType::MAP[$type];
        $table = ContentType::table($type);

        if ($table === null) {
            abort(404, 'Unknown content table');
        }

        $query = \DB::table($table)
            ->selectRaw($entry['list']);

        // The tables the row exits rather than stores — the soft-deleted row
        // lives on them, the union must not carry it back: a deleted row
        // cannot be edited, approved or rejected, so the queue may not hand
        // it a form it will refuse.
        if (in_array(SoftDeletes::class, \class_uses_recursive(ContentType::model($type)), true)) {
            $query = $query->whereNull('deleted_at');
        }

        return $query
            // The Konten_Situs table shares one index with both kinds: the
            // row must not leave the kind it is proposed under — the kind the
            // table stores, keyed by the type.
            ->when($table === 'konten_situs', fn ($query) => $query->where('jenis', ContentType::jenis($type)))
            ->when($status !== null, fn ($query) => $query->where('status', $status));
    }
}
