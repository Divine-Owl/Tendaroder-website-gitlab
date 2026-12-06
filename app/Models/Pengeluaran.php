<?php

namespace App\Models;

use Database\Factories\PengeluaranFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['budget_event_id', 'tanggal_pengeluaran', 'jumlah', 'keterangan'])]
class Pengeluaran extends Model
{
    /** @use HasFactory<PengeluaranFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The specification's table name.
     *
     * Laravel pluralises the model name to `pengeluarans`, but the
     * specification's table is `pengeluaran` (concept/09-data-model.md:69),
     * so the name is declared here rather than a second table being invented
     * beside the first.
     *
     * @var string
     */
    protected $table = 'pengeluaran';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'budget_event_id' => 'integer',
            'tanggal_pengeluaran' => 'date',
            'jumlah' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The budget line this expenditure belongs to.
     */
    public function budgetEvent(): BelongsTo
    {
        return $this->belongsTo(BudgetEvent::class, 'budget_event_id');
    }
}
