<?php

namespace App\Models;

use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A booking or a consultation (concept/pages/booking.md:16-46,
 * concept/pages/consultation.md:17-31).
 *
 * The order is the event module's front door: it becomes an `Event` once,
 * and it carries no `deleted_at`, because the specification gives the queue
 * no delete action and the audit trail keeps its referent.
 *
 * The model writes no status and records no audit row — the queue does both.
 */
#[Fillable([
    'jenis',
    'client_id',
    'status',
    'jenis_acara',
    'tanggal_acara',
    'lokasi',
    'topik',
    'preferensi_waktu',
    'keterangan',
    'alasan_penolakan',
    'event_id',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => OrderKind::class,
            'status' => OrderStatus::class,
            'jenis_acara' => JenisAcara::class,
            'tanggal_acara' => 'date',
            'client_id' => 'integer',
            'event_id' => 'integer',
        ];
    }

    /**
     * The Client who submitted the order.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * The order's requested lines.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The event the order became, once.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Whether the order still waits for the queue's decision.
     */
    public function isPending(): bool
    {
        return $this->status === OrderStatus::Diajukan;
    }

    /**
     * Whether the order is closed — refused or finished.
     */
    public function isClosed(): bool
    {
        return in_array($this->status, [OrderStatus::Ditolak, OrderStatus::Selesai], true);
    }

    /**
     * Whether the order is a booking rather than a consultation.
     */
    public function isBooking(): bool
    {
        return $this->jenis === OrderKind::Pemesanan;
    }

    /**
     * Whether the order already became an event.
     */
    public function hasEvent(): bool
    {
        return $this->event_id !== null;
    }

    /**
     * The order's estimate — the sum of the snapshot prices of its lines.
     *
     * The one home of the figure: the form's summary, the queue's detail and
     * the Client's dashboard all read it, so the estimate the Client saw is
     * the estimate the queue reads. A line without a price contributes
     * nothing: the figure is a sum, never a guess.
     */
    public function estimasi(): int
    {
        return (int) $this->items->sum(fn (OrderItem $item): int => $item->hargaTotal() ?? 0);
    }
}
