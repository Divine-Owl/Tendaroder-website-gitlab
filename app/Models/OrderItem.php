<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One requested line of an order (concept/pages/booking.md:20-23).
 *
 * The line carries a **snapshot** of the item's name, tier and example price
 * — what the Client saw when it submitted the form. The catalogue may move
 * on; the line does not follow it.
 */
#[Fillable([
    'order_id',
    'catalog_item_id',
    'catalog_package_id',
    'nama_item',
    'tier',
    'harga_contoh',
    'jumlah',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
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
            'harga_contoh' => 'integer',
            'jumlah' => 'integer',
            'order_id' => 'integer',
            'catalog_item_id' => 'integer',
            'catalog_package_id' => 'integer',
        ];
    }

    /**
     * The order the line belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The package the line was made from, when it is still there.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(CatalogPackage::class, 'catalog_package_id');
    }

    /**
     * The item the line was ordered from.
     *
     * A single (a la carte) line names the item itself and no package; a
     * package line names both, and this is the relation the queue reads for
     * the vendor that supplies it.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class, 'catalog_item_id');
    }

    /**
     * The line's total — the snapshot price times the quantity, or null when
     * the line carries no price.
     */
    public function hargaTotal(): ?int
    {
        if ($this->harga_contoh === null) {
            return null;
        }

        return $this->harga_contoh * $this->jumlah;
    }
}
