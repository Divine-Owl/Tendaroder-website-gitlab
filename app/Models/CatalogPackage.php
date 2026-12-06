<?php

namespace App\Models;

use Database\Factories\CatalogPackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One size option of a catalogue item — 4×6, 6×8, 10×20, …, with its own
 * price (user decision 2026-11-05: the size is the tier).
 *
 * The package carries no status of its own: the **item** is the governed
 * unit, so a package follows its item.
 */
#[Fillable(['catalog_item_id', 'tier', 'harga', 'keterangan'])]
class CatalogPackage extends Model
{
    /** @use HasFactory<CatalogPackageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tier' => 'string',
            'harga' => 'integer',
            'catalog_item_id' => 'integer',
        ];
    }

    /**
     * The item this tier belongs to.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class, 'catalog_item_id');
    }
}
