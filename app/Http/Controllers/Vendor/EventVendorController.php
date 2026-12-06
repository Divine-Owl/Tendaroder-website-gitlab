<?php

namespace App\Http\Controllers\Vendor;

use App\Audit\AuditLogger;
use App\Enums\EventVendorStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreEventVendorRequest;
use App\Http\Requests\Vendor\UpdateEventVendorRequest;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\KebutuhanEvent;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The event-vendor relation — linking one of an event's needs to an active
 * vendor (concept/06-vendor-management.md:40-54, 56-70, 72-78).
 *
 * The relation is vendor data, so its capability is the Vendor module's, not
 * the Event module's (concept/02-roles-permissions.md:63 — "kaitan event" is
 * the Vendor sub-class's own work). The event delete and the need delete both
 * cascade to their relations: the cascade is a consequence of the delete the
 * actor was already authorised to perform, not a second vendor write.
 *
 * The status is never taken from the payload: every create and every edit
 * forces Menunggu Persetujuan, because concept/06-vendor-management.md:58-59
 * says so and the Owner's decision (Task 23) is the only thing that may move
 * it after that.
 */
class EventVendorController extends Controller
{
    /**
     * Show the add-relation form of an event.
     *
     * The screen is write-only: a read-only account gets 403 here, not a
     * hidden button.
     */
    public function create(Event $event): View
    {
        Gate::authorize('write-module', Module::Vendor);

        return view('vendor.event-vendor.form', [
            'relation' => new EventVendor,
            'event' => $event,
            'mode' => 'create',
            'heading' => 'Hubungkan Vendor',
            'headingEnglish' => 'Link a vendor',
            'submitLabel' => 'Simpan',
            'vendors' => $this->vendorOptions(null),
            'needs' => $this->needOptions($event),
            'formAction' => route('events.vendor.store', $event),
            'cancelUrl' => $this->vendorTabUrl($event),
            'english' => StoreEventVendorRequest::englishMessages(session(StoreEventVendorRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the relation the request describes.
     *
     * The request has already authorised the write. The relation row and the
     * audit row that records its creation commit together or not at all: a
     * relation that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function store(StoreEventVendorRequest $request, Event $event): RedirectResponse
    {
        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $event): void {
            $relation = $event->eventVendors()->create([
                'vendor_id' => (int) $request->input('vendor_id'),
                'kebutuhan_event_id' => (int) $request->input('kebutuhan_event_id'),
                // Forced: concept/06-vendor-management.md:58-59. A crafted
                // payload cannot start a relation anywhere but pending.
                'status_vendor' => EventVendorStatus::MenungguPersetujuan,
            ]);

            AuditLogger::record($actor, 'buat', 'vendor', $relation->id, null, $relation->auditPayload());
        });

        return $this->backToVendorTab($event);
    }

    /**
     * Show the edit form of a relation.
     *
     * A relation is a resource of exactly one event: a crafted URL pairing this
     * event with another event's relation is a resource that does not exist, so
     * it is refused with 404 rather than editing the wrong row.
     */
    public function edit(Event $event, EventVendor $eventVendor): View
    {
        Gate::authorize('write-module', Module::Vendor);

        $this->authorizeRelationBelongsToEvent($event, $eventVendor);

        return view('vendor.event-vendor.form', [
            'relation' => $eventVendor,
            'event' => $event,
            'mode' => 'edit',
            'heading' => 'Ubah Relasi Vendor',
            'headingEnglish' => 'Edit vendor link',
            'submitLabel' => 'Simpan',
            'vendors' => $this->vendorOptions($eventVendor->vendor_id),
            'needs' => $this->needOptions($event),
            'formAction' => route('events.vendor.update', [$event, $eventVendor]),
            'cancelUrl' => $this->vendorTabUrl($event),
            'english' => UpdateEventVendorRequest::englishMessages(session(UpdateEventVendorRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes to a relation.
     *
     * Editing an approved relation re-opens it (the master plan's ruling) and
     * the approved snapshot stays frozen (Task 23), because
     * concept/09-data-model.md:195-196 says a post-approval edit "only shows
     * as variance". The before payload is captured before the fill, so the row
     * carries the real prior state rather than the new one.
     *
     * The change and its audit row commit together or not at all.
     */
    public function update(UpdateEventVendorRequest $request, Event $event, EventVendor $eventVendor): RedirectResponse
    {
        $this->authorizeRelationBelongsToEvent($event, $eventVendor);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $actor, $eventVendor): void {
            $before = $eventVendor->auditPayload();

            $eventVendor->fill([
                'vendor_id' => (int) $request->input('vendor_id'),
                'kebutuhan_event_id' => (int) $request->input('kebutuhan_event_id'),
            ]);

            // Editing a relation reopens it to pending, whatever its prior
            // state: the Owner's decision was made on a different facts.
            $eventVendor->status_vendor = EventVendorStatus::MenungguPersetujuan;
            $eventVendor->save();

            AuditLogger::record($actor, 'ubah', 'vendor', $eventVendor->id, $before, $eventVendor->auditPayload());
        });

        return $this->backToVendorTab($event);
    }

    /**
     * Deactivate a relation.
     *
     * The model soft-deletes, so the row and the audit trail keep their
     * referent. The delete needs no confirmation screen — the specification
     * asks for one on the event, not on a relation — so a plain POST is
     * enough.
     *
     * Deactivating a link does not withdraw an approval record (the master
     * plan's ruling): the decision was made on the facts that existed then,
     * and the log is append-only.
     */
    public function destroy(Event $event, EventVendor $eventVendor): RedirectResponse
    {
        Gate::authorize('write-module', Module::Vendor);

        $this->authorizeRelationBelongsToEvent($event, $eventVendor);

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $eventVendor): void {
            $before = $eventVendor->auditPayload();

            $eventVendor->delete();

            AuditLogger::record($actor, 'hapus', 'vendor', $eventVendor->id, $before, null);
        });

        return $this->backToVendorTab($event);
    }

    /**
     * The active vendors the select offers, ordered by name, plus the current
     * vendor when it is not in that set.
     *
     * The relation's own vendor stays selectable whatever its status:
     * concept/06-vendor-management.md:74 keeps it in old records, and an edit
     * that silently dropped it from the select would change the vendor on a
     * save the visitor did not intend. A deleted vendor must still be nameable
     * and re-submittable, or the edit form could not be saved at all.
     *
     * @return Collection<int, Vendor>
     */
    private function vendorOptions(?int $currentVendorId): Collection
    {
        $vendors = Vendor::query()
            ->where('status_vendor', 'Aktif')
            ->orderBy('nama_vendor')
            ->orderBy('id')
            ->get();

        // The relation's own vendor stays selectable whatever its status.
        if ($currentVendorId !== null && $vendors->doesntContain('id', $currentVendorId)) {
            $current = Vendor::withTrashed()->find($currentVendorId);

            if ($current !== null) {
                $vendors = $vendors->push($current)->sortBy(fn ($vendor) => [$vendor->nama_vendor, $vendor->id])->values();
            }
        }

        return $vendors;
    }

    /**
     * The event's live needs, ordered by id.
     *
     * @return Collection<int, KebutuhanEvent>
     */
    private function needOptions(Event $event): Collection
    {
        return $event->needs()->orderBy('id')->get();
    }

    /**
     * Refuse a relation that does not belong to the event the URL names.
     *
     * The routes nest the relation under its event, so the pair is the
     * resource: a relation of another event does not exist inside this parent,
     * and a silent edit of the wrong row is the failure this closes.
     */
    private function authorizeRelationBelongsToEvent(Event $event, EventVendor $eventVendor): void
    {
        if ($eventVendor->event_id !== $event->id) {
            abort(404);
        }
    }

    /**
     * The detail screen's Vendor tab, as an address.
     *
     * The form's Batal link needs the address itself: a response rendered
     * into an href would put the whole HTTP message into the link, and the
     * reader would follow a URL that answers 404.
     */
    private function vendorTabUrl(Event $event): string
    {
        return route('events.show', ['event' => $event->id, 'tab' => 'vendor']);
    }

    /**
     * Return to the detail screen, opened on the Vendor tab.
     *
     * The tab is part of the URL, so a mutation lands the visitor back on the
     * section that shows the row they just changed.
     */
    private function backToVendorTab(Event $event): RedirectResponse
    {
        return redirect()->to($this->vendorTabUrl($event));
    }
}
