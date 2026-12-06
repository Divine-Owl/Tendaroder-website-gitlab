<?php

namespace App\Models;

use Database\Factories\KebutuhanEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['event_id', 'nama_kebutuhan', 'jumlah', 'harga'])]
class KebutuhanEvent extends Model
{
    /** @use HasFactory<KebutuhanEventFactory> */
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
            'jumlah' => 'integer',
            'harga' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The event this need belongs to.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The vendor relations pointing at this need.
     */
    public function eventVendors(): HasMany
    {
        return $this->hasMany(EventVendor::class, 'kebutuhan_event_id');
    }

    /**
     * The line total in whole rupiah — quantity times unit price.
     *
     * Values are guarded so a missing or non-numeric attribute totals zero
     * instead of raising a TypeError while the detail tab renders.
     */
    public function total(): int
    {
        $jumlah = is_numeric($this->jumlah) ? (int) $this->jumlah : 0;
        $harga = is_numeric($this->harga) ? (int) $this->harga : 0;

        return $jumlah * $harga;
    }
}
