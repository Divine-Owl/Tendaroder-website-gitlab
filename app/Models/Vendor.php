<?php

namespace App\Models;

use App\Enums\VendorStatus;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nama_vendor', 'jenis_vendor', 'alamat', 'kontak', 'status_vendor'])]
class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_vendor' => VendorStatus::class,
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The event relations linked to this vendor.
     *
     * The vendor detail and the vendor report read this half:
     * concept/08-reports-audit.md:50-52 makes the vendor's event links the
     * second half of the vendor report.
     */
    public function eventVendors(): HasMany
    {
        return $this->hasMany(EventVendor::class);
    }

    /**
     * The vendor's own account, when it has one.
     *
     * Vendors are records *and* users (owner decision 2026-11-09): the Manager
     * creates the account from this record, and the vendor confirms its
     * assignments in its own portal. A vendor without an account answers null
     * here, and the detail screen offers the creation form.
     */
    public function akun(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * The catalogue items this vendor supplies.
     *
     * The catalogue is vendor-owned (owner decision 2026-11-09): the vendor
     * files its own items from its portal, and the public card names the
     * vendor they come from.
     */
    public function catalogItems(): HasMany
    {
        return $this->hasMany(CatalogItem::class);
    }

    /**
     * The record's audited facts, in the ratified order.
     *
     * One home: the create, the edit and the delete all send this payload, so
     * the audit row's shape cannot drift between them. The status is its
     * database value because the payload is stored as JSON.
     *
     * @return array<string, mixed>
     */
    public function auditPayload(): array
    {
        return [
            'id_vendor' => $this->getKey(),
            'nama_vendor' => $this->nama_vendor,
            'jenis_vendor' => $this->jenis_vendor,
            'alamat' => $this->alamat,
            'kontak' => $this->kontak,
            'status_vendor' => $this->status_vendor->value,
        ];
    }
}
