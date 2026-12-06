<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\CatalogItem;
use App\Models\EventVendor;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Collection;

/**
 * The Web Manager's read of the vendor portal (`/vendor`).
 *
 * The portal is the vendor's own screen, and the Web Manager is not a vendor:
 * it holds no vendor record, so it has no rows of its own to read. The house
 * answer for that case already exists — the Client dashboard renders a
 * **deterministic representative client** (the lowest id) when a Web Manager
 * opens it, and redacts what it shows (`app/Support/ReviewMode.php`).
 *
 * This class is that same idea, one surface over: the representative is the
 * **lowest-id vendor**, and the redaction follows the mode's contract — the
 * names become deterministic labels (`Event A`, `Need A`, `Item A`), the money
 * becomes `Rp ••••••`, and the counts, statuses and dates stay, because the
 * shape of the screen is what a UI review is reading.
 *
 * **The read only.** The portal's POSTs — answering an assignment, filing a
 * catalogue item — stay closed to the Web Manager. The Web Manager reads
 * operational data; it never writes it (concept/02-roles-permissions.md, key
 * rule 6; concept/pages/web-manager.md:52). The redacted screen therefore
 * carries no answer buttons at all, and the POSTs answer 403 on their own.
 */
final class VendorReview
{
    /**
     * The vendor the review stands for, or null when the register is empty.
     *
     * The lowest id, exactly as the Client dashboard's representative client:
     * a deterministic row, so the same screen renders the same way every
     * time. With no vendor on the register the caller renders its own empty
     * state rather than borrowing a row.
     */
    public static function representativeVendor(): ?Vendor
    {
        return Vendor::query()->orderBy('id')->first();
    }

    /**
     * The assignments of one vendor, ready for the review screen.
     *
     * @return Collection<int, EventVendor>
     */
    public static function assignments(Vendor $vendor): Collection
    {
        return EventVendor::query()
            ->where('vendor_id', $vendor->id)
            ->with(['event', 'need'])
            ->get();
    }

    /**
     * The catalogue items of one vendor, ready for the review screen.
     *
     * @return Collection<int, CatalogItem>
     */
    public static function items(Vendor $vendor): Collection
    {
        return CatalogItem::query()
            ->where('vendor_id', $vendor->id)
            ->with(['category', 'packages'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Whether this account may read the vendor portal at all.
     *
     * Two facts: the role is the Web Manager, and the mode is on for that role
     * alone. A real Vendor account never comes through here — it reads the
     * portal as itself, unredacted, through its own controllers.
     */
    public static function active(?User $user): bool
    {
        return $user !== null && $user->role() === Role::WebManager;
    }

    /**
     * Replace every name and free-text string the review screen would print
     * with a deterministic label, on the very rows the view is about to
     * receive.
     *
     * The registry lives in the one `ReviewMode` instance, so the event that
     * is `Event A` in the portal is the same `Event A` in the item register
     * beside it.
     *
     * What is redacted: the event's name and location, the need's name, the
     * vendor's own name and the item's name and category. What stays: the
     * dates, the quantities, the statuses and the counts — the shape of the
     * screen, which is what a review reads.
     *
     * @param  Collection<int, EventVendor>  $assignments
     * @param  Collection<int, CatalogItem>  $items
     */
    public static function redact(
        ReviewMode $review,
        Collection $assignments,
        Collection $items,
        ?Vendor $vendor,
    ): void {
        if ($vendor !== null) {
            $vendor->setAttribute('nama_vendor', $review->labelFor('Vendor', (string) $vendor->nama_vendor));
            $vendor->setAttribute('jenis_vendor', $review->labelFor('Jenis', (string) $vendor->jenis_vendor));
        }

        foreach ($assignments as $assignment) {
            $event = $assignment->event;

            if ($event !== null) {
                $event->setAttribute('nama_event', $review->labelFor('Event', (string) $event->nama_event));

                // The location is a place a person wrote: it is a name too.
                if ($event->lokasi !== null) {
                    $event->setAttribute('lokasi', $review->labelFor('Lokasi', (string) $event->lokasi));
                }
            }

            $need = $assignment->need;

            if ($need !== null) {
                $need->setAttribute('nama_kebutuhan', $review->labelFor('Need', (string) $need->nama_kebutuhan));
            }

            // The vendor's own note is text a person typed, so it is a label
            // here too.
            if ($assignment->catatan_vendor !== null) {
                $assignment->setAttribute('catatan_vendor', $review->labelFor('Catatan', (string) $assignment->catatan_vendor));
            }
        }

        foreach ($items as $item) {
            $item->setAttribute('nama', $review->labelFor('Item', (string) $item->nama));

            if ($item->category !== null) {
                $item->category->setAttribute('nama', $review->labelFor('Kategori', (string) $item->category->nama));

                if ($item->category->nama_en !== null) {
                    $item->category->setAttribute('nama_en', $review->labelFor('Kategori', (string) $item->category->nama_en));
                }
            }
        }
    }
}
