<?php

namespace App\Models;

use App\Enums\KontenStatus;
use App\Models\Concerns\GovernedContent;
use Database\Factories\PromotionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A promotion and the period it runs in (concept/pages/promotions.md:10-24).
 *
 * There is no `aktif` column: "active" is derived from the period, so the
 * flag cannot drift overnight. The scope and the helper are the one home of
 * that question, and no view compares dates.
 */
#[Fillable(['judul', 'potongan', 'keterangan', 'mulai', 'selesai', 'urutan', 'penulis_id'])]
class Promotion extends Model
{
    /** @use HasFactory<PromotionFactory> */
    use GovernedContent, HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'selesai' => 'date',
            'status' => KontenStatus::class,
            'penulis_id' => 'integer',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
            'urutan' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Whether the promotion still runs.
     *
     * The last day of the period counts as active: the period ends when the
     * day after it begins.
     */
    public function isActive(): bool
    {
        return $this->selesai !== null && $this->selesai->gte(today()->startOfDay());
    }

    /**
     * The promotions that still run.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereDate('selesai', '>=', today());
    }

    /**
     * The promotions whose period has passed.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function scopeBerakhir(Builder $query): Builder
    {
        return $query->whereDate('selesai', '<', today());
    }
}
