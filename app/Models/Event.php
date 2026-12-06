<?php

namespace App\Models;

use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nama_event', 'tanggal_event', 'lokasi', 'alamat', 'jam_mulai', 'deskripsi', 'status_event', 'client_id'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_event' => 'date',
            // Stored as "HH:MM"; a string cast keeps the value untouched.
            'jam_mulai' => 'string',
            'status_event' => EventStatus::class,
            'client_id' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The Client the event was booked for.
     *
     * Optional: an event may be recorded before a Client account is linked.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * The event's needs — the lines of the Kebutuhan tab.
     */
    public function needs(): HasMany
    {
        return $this->hasMany(KebutuhanEvent::class);
    }

    /**
     * The vendor relations linked to the event — the Vendor tab's rows.
     */
    public function eventVendors(): HasMany
    {
        return $this->hasMany(EventVendor::class);
    }

    /**
     * The event's budget lines — the Anggaran tab's rows.
     *
     * The default soft-delete scope excludes a line that was already
     * deactivated, so a caller that needs the trashed ones asks for them
     * explicitly, exactly as `needs()` does.
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(BudgetEvent::class);
    }
}
