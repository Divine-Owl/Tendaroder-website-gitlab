<?php

namespace App\Models;

use App\Enums\CatalogAvailability;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Models\Concerns\GovernedContent;
use Database\Factories\CatalogItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A catalogue item — one rentable thing with its three packages
 * (concept/pages/catalogue.md:14-22).
 *
 * The item is the governed unit: its packages follow it, and editing one of
 * them returns the item to `menunggu`.
 *
 * The `status`, the approver and the rejection note are **not** fillable:
 * they are the proposal flow's, and a crafted payload may not publish
 * itself.
 */
#[Fillable([
    'nama',
    'slug',
    'deskripsi',
    'kapasitas',
    'ketersediaan',
    'harga_m2',
    // The item's own facts since the catalogue became vendor-owned (owner
    // decision 2026-11-09): who supplies it, the tab it sits under, and — for
    // a single item — its price.
    'vendor_id',
    'category_id',
    'jenis',
    'harga',
    'media_id',
    'urutan',
    'penulis_id',
])]
class CatalogItem extends Model
{
    /** @use HasFactory<CatalogItemFactory> */
    use GovernedContent, HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ketersediaan' => CatalogAvailability::class,
            'status' => KontenStatus::class,
            'jenis' => CatalogItemType::class,
            'harga_m2' => 'integer',
            'harga' => 'integer',
            'vendor_id' => 'integer',
            'category_id' => 'integer',
            'media_id' => 'integer',
            'penulis_id' => 'integer',
            'disetujui_oleh' => 'integer',
            'disetujui_pada' => 'datetime',
            'urutan' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The item's three tiers.
     */
    public function packages(): HasMany
    {
        return $this->hasMany(CatalogPackage::class, 'catalog_item_id');
    }

    /**
     * The card's photo, from the Media Library.
     *
     * The photo is optional: a card without one renders a labelled
     * placeholder.
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /**
     * The vendor that supplies the item, when one does.
     *
     * Null is a company-owned item — the tents the business owns outright —
     * and the card then names no vendor rather than an empty one.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * The tab the item sits under, when it is filed.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CatalogCategory::class, 'category_id');
    }

    /**
     * Whether the item prices through its packages rather than one amount.
     */
    public function isPackage(): bool
    {
        return $this->jenis === CatalogItemType::Paket;
    }

    /**
     * Whether the item is one thing at one price, ordered a la carte.
     */
    public function isSingle(): bool
    {
        return $this->jenis === CatalogItemType::Satuan;
    }

    /**
     * The item's price, or null when it carries none.
     *
     * The one home of that figure: the catalogue card, the booking form's
     * estimate and the order's summary read it here. A package item prices
     * through its cheapest tier — the card's "from" figure — and a single
     * item through its own `harga`.
     */
    public function hargaTerendah(): ?int
    {
        if ($this->isSingle()) {
            return $this->harga;
        }

        return $this->packages->min('harga');
    }
}
