<?php

namespace App\Models;

use App\Enums\EventVendorStatus;
use App\Enums\KonfirmasiVendor;
use Database\Factories\EventVendorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'event_id',
    'vendor_id',
    'kebutuhan_event_id',
    'status_vendor',
    'alasan_penolakan',
    // The vendor's own answer, beside the staff/owner decision above
    // (owner decision 2026-11-09).
    'konfirmasi',
    'catatan_vendor',
    'dikonfirmasi_pada',
    'vendor_seen_at',
])]
class EventVendor extends Model
{
    /** @use HasFactory<EventVendorFactory> */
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
            'vendor_id' => 'integer',
            'kebutuhan_event_id' => 'integer',
            'status_vendor' => EventVendorStatus::class,
            'alasan_penolakan' => 'string',
            // The vendor's own answer to the assignment: a third fact,
            // stored beside the staff/owner decision, never in place of it.
            'konfirmasi' => KonfirmasiVendor::class,
            'catatan_vendor' => 'string',
            'dikonfirmasi_pada' => 'datetime',
            // Null means the vendor has not opened the assignment yet.
            'vendor_seen_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The event the relation was created for.
     *
     * Plain, with no soft-delete bypass: a live relation always has a live
     * event, because deleting the event deactivates its relations with it.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The vendor, even after deactivation or deletion.
     *
     * concept/06-vendor-management.md:74 — "Vendor nonaktif … tetap ada di data
     * lama": a relation row must keep naming its vendor, so the relation
     * resolves it through the soft-delete scope rather than rendering an em
     * dash where the vendor's name belongs.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class)->withTrashed();
    }

    /**
     * The need the relation points at, even after its deactivation.
     *
     * The same reason as `vendor()`: deactivating a need deactivates the
     * relations that name it (the master plan's ruling), but the row is read
     * back in reports and in the tab's history, and must still name its need.
     * The explicit key keeps the column and the relation visibly one thing.
     */
    public function need(): BelongsTo
    {
        return $this->belongsTo(KebutuhanEvent::class, 'kebutuhan_event_id')->withTrashed();
    }

    /**
     * The relation's audited facts, in the ratified order.
     *
     * One home for both the decision's payload and the create's. The JSON
     * status is its database value, and `id_event_vendor` is load-bearing: the
     * closed audit vocabulary files a relation under the `vendor` entity too,
     * so this key is what tells a relation's audit row from a vendor record's.
     *
     * @return array<string, mixed>
     */
    public function auditPayload(): array
    {
        return [
            'id_event_vendor' => $this->getKey(),
            'id_event' => $this->event_id,
            'id_vendor' => $this->vendor_id,
            'id_kebutuhan' => $this->kebutuhan_event_id,
            'status_vendor' => $this->status_vendor->value,
        ];
    }
}
