<?php

namespace App\Models;

use App\Enums\BudgetEventStatus;
use Database\Factories\BudgetEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['event_id', 'nama_anggaran', 'kategori_biaya', 'anggaran', 'keterangan', 'status_budget', 'catatan_penolakan'])]
class BudgetEvent extends Model
{
    /** @use HasFactory<BudgetEventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'anggaran' => 'integer',
            'status_budget' => BudgetEventStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The event this budget line belongs to.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The line's expenditures.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Pengeluaran::class);
    }

    /**
     * The line's realisation — the sum of its live expenses.
     *
     * There is no `realisasi` column: the specification's own formula is
     * `Σ pengeluaran` (concept/07-budgeting.md:15), and a stored copy would drift
     * the moment an expense is edited or deactivated. A screen that eager-loads
     * the rows is served from the collection, a screen that eager-loads
     * `withSum('expenses', 'jumlah')` from the aggregate; any other caller pays
     * one query.
     */
    public function realisasi(): int
    {
        if ($this->relationLoaded('expenses')) {
            return (int) $this->expenses->sum('jumlah');
        }

        $aggregate = $this->expenses_sum_jumlah ?? null;

        return $aggregate === null
            ? (int) $this->expenses()->sum('jumlah')
            : (int) $aggregate;
    }
}
