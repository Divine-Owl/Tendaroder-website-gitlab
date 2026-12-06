<?php

namespace App\Models;

use Database\Factories\CatalogCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A catalogue category — the tab an item is filed under
 * (owner decision 2026-11-09).
 *
 * The Manager owns the list; a vendor filing an item may also propose a name.
 * The category is the public catalogue's navigation, so it is **deactivated**,
 * never deleted: deleting one would leave its items unfiled, and the audit log
 * is the register of what happened, not a cascade.
 */
#[Fillable(['nama', 'nama_en', 'slug', 'urutan', 'aktif'])]
class CatalogCategory extends Model
{
    /** @use HasFactory<CatalogCategoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
            'created_by_id' => 'integer',
        ];
    }

    /**
     * The items filed under this category.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CatalogItem::class, 'category_id');
    }

    /**
     * The category that proposed it.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * The categories the public catalogue shows, in their editorial order.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<covariant CatalogCategory>  $query
     * @return \Illuminate\Database\Eloquent\Builder<covariant CatalogCategory>
     */
    public function scopeAktif(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * The label pair the interface shows: Indonesian first, English second.
     *
     * An English name is optional: an Indonesian-only category renders the
     * same word on both locales rather than an empty chip.
     *
     * @return array{id: string, en: string}
     */
    public function label(): array
    {
        return [
            'id' => (string) $this->nama,
            'en' => (string) ($this->nama_en ?: $this->nama),
        ];
    }
}
