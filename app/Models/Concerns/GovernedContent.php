<?php

namespace App\Models\Concerns;

use App\Enums\KontenStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The governance every public content row carries
 * (concept/09-data-model.md:93-141).
 *
 * Four tables are governed — the catalogue item, the gallery album, the
 * promotion and the testimonial — and they are governed the same way: one
 * `status` column, one author, one approver. The trait is the one home of
 * that vocabulary, so the content workspace and the Owner's queue never
 * special-case one of the four.
 *
 * The trait **declares** the scopes and the relations only. It never writes a
 * status, never records an audit row and never opens a transaction: those are
 * the proposal flow's, and a trait that decided would put the approval path
 * in two places.
 */
trait GovernedContent
{
    /**
     * The rows the public pages may show.
     *
     * The public pages read this scope and nothing else — no public query
     * filters `status` itself.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', KontenStatus::Disetujui->value);
    }

    /**
     * The rows waiting for the Owner's decision.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', KontenStatus::Menunggu->value);
    }

    /**
     * The account that proposed the row — the Marketing staffer or the
     * Manager.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /**
     * The Owner who approved the row, when it was approved.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * Whether the row is the approved one.
     */
    public function isApproved(): bool
    {
        return $this->status === KontenStatus::Disetujui;
    }

    /**
     * Whether the row waits for the Owner's decision.
     */
    public function isPending(): bool
    {
        return $this->status === KontenStatus::Menunggu;
    }
}
