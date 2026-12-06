<?php

namespace App\Http\Controllers\Vendor;

use App\Audit\AuditLogger;
use App\Enums\KonfirmasiVendor;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventVendor;
use App\Models\User;
use App\Models\Vendor;
use App\Support\ReviewMode;
use App\Support\VendorReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Vendor — the vendor's own portal (`/vendor`).
 *
 * Vendors are records *and* accounts (owner decision 2026-11-09): an assigned
 * vendor answers for itself here instead of staff notifying it by WhatsApp or
 * email. The answer is a third fact on the `event_vendors` row, stored beside
 * the staff/owner decision — it never replaces it.
 *
 * The controller is named `VendorPortal` because `VendorController` already
 * exists next door: that one is the staff-facing module, this one is the
 * vendor's own screen, and the two must never be confused.
 *
 * The page is deliberately narrow. A vendor sees its own assignments and
 * nothing else: no budget, no expenditure, no other vendor, no rejection note
 * (that one is staff-facing), no audit.
 */
class VendorPortalController extends Controller
{
    /**
     * Every string the portal renders, Indonesian first, English second.
     *
     * One map, so the page cannot drift between languages, and the view reads
     * it through `tval()` exactly as the other screens do.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Penugasan Saya', 'en' => 'My assignments'],
        'lede' => [
            'id' => 'Event yang memakai layanan Anda. Konfirmasi ketersediaan Anda pada setiap kebutuhan di bawah.',
            'en' => 'Events that use your services. Confirm your availability for each need below.',
        ],
        'empty' => [
            'id' => 'Belum ada penugasan untuk Anda.',
            'en' => 'You have no assignments yet.',
        ],
        'noEvent' => ['id' => 'Event tidak tersedia', 'en' => 'Event unavailable'],
        'dateLabel' => ['id' => 'Tanggal', 'en' => 'Date'],
        'locationLabel' => ['id' => 'Lokasi', 'en' => 'Location'],
        'colNeed' => ['id' => 'Kebutuhan', 'en' => 'Need'],
        'colQuantity' => ['id' => 'Jumlah', 'en' => 'Quantity'],
        'colStaff' => ['id' => 'Keputusan staff', 'en' => 'Staff decision'],
        'colAnswer' => ['id' => 'Konfirmasi Anda', 'en' => 'Your answer'],
        'baru' => ['id' => 'Baru', 'en' => 'New'],
        'confirm' => ['id' => 'Konfirmasi', 'en' => 'Confirm'],
        'decline' => ['id' => 'Tidak bisa', 'en' => 'Not available'],
        'noteLabel' => ['id' => 'Catatan (wajib saat menolak)', 'en' => 'Note (required when declining)'],
        'notePlaceholder' => [
            'id' => 'Tuliskan alasan Anda, maksimal 500 karakter.',
            'en' => 'Write your reason, at most 500 characters.',
        ],
        'noteHeading' => ['id' => 'Catatan Anda', 'en' => 'Your note'],
        'noteError' => [
            'id' => 'Catatan wajib diisi saat menolak penugasan, maksimal 500 karakter.',
            'en' => 'A note is required when you decline an assignment, at most 500 characters.',
        ],
        'answeredAt' => ['id' => 'Dikonfirmasi pada', 'en' => 'Answered on'],
        'notAnswered' => ['id' => 'Belum dijawab', 'en' => 'Not answered'],

        // The tab filter, the search bar and the accordion's brief fields.
        'tabAll' => ['id' => 'Semua', 'en' => 'All'],
        'tabPending' => ['id' => 'Menunggu', 'en' => 'Pending'],
        'tabAvailable' => ['id' => 'Tersedia', 'en' => 'Available'],
        'tabUnavailable' => ['id' => 'Tidak Tersedia', 'en' => 'Unavailable'],
        'searchLabel' => ['id' => 'Cari event', 'en' => 'Search events'],
        'searchPlaceholder' => [
            'id' => 'Cari nama event, lokasi, atau alamat…',
            'en' => 'Search by event name, location, or address…',
        ],
        'searchSubmit' => ['id' => 'Cari', 'en' => 'Search'],
        'accordionDetail' => ['id' => 'Rincian', 'en' => 'Details'],
        'timeLabel' => ['id' => 'Jam', 'en' => 'Time'],
        'addressLabel' => ['id' => 'Alamat', 'en' => 'Address'],

        // The Web Manager's review mode: the banner the redacted screen
        // carries, and the two headings the review screen shows instead of
        // the vendor's own.
        'reviewBanner' => [
            'id' => 'Mode tinjauan — data disamarkan untuk analisis UI/UX.',
            'en' => 'Review mode — data is redacted for UI/UX analysis.',
        ],
        'reviewTitle' => ['id' => 'Pratinjau portal vendor', 'en' => 'Vendor portal preview'],
        'reviewLede' => [
            'id' => 'Portal vendor dibuka dalam mode tinjauan: nama disamarkan, bentuk layar tetap utuh. Tindakan vendor tidak tersedia.',
            'en' => 'The vendor portal is open in review mode: names are redacted, the shape of the screen stays intact. The vendor\'s own actions are not available.',
        ],

        // The short confirmation shown after an answer, keeping the triage
        // session oriented.
        'noticeConfirmed' => ['id' => 'Ketersediaan dikonfirmasi.', 'en' => 'Availability confirmed.'],
        'noticeDeclined' => ['id' => 'Penugasan ditolak.', 'en' => 'Assignment declined.'],
    ];

    /**
     * The portal.
     *
     * The "Baru" badge is a one-load signal: the rows that were unseen are
     * collected *before* the stamp, so the page renders their badge exactly
     * once — the same rows read as seen on the next request.
     *
     * A Web Manager reads the same page in review mode: the representative
     * vendor's rows, with the names and the money redacted, and without the
     * answer buttons — the portal's POSTs stay closed to that role.
     */
    public function index(Request $request): View
    {
        $account = $request->user();
        $review = ReviewMode::for($account);

        if ($review !== null) {
            return $this->reviewIndex($review, $request);
        }

        $account = $this->portalAccount($request);

        $answer = $this->answerFromRequest($request);
        $term = $this->cariFromRequest($request);

        $assignments = EventVendor::query()
            ->where('vendor_id', $account->vendor_id)
            ->with(['event', 'need'])
            ->get();

        $sorted = $this->sortAssignments($assignments);

        $newIds = $sorted
            ->filter(fn (EventVendor $row): bool => $row->vendor_seen_at === null)
            ->pluck('id')
            ->all();

        if ($newIds !== []) {
            // Scoped to this vendor and to the still-unseen rows, so a
            // concurrent load can never stamp another vendor's row.
            EventVendor::query()
                ->whereIn('id', $newIds)
                ->where('vendor_id', $account->vendor_id)
                ->whereNull('vendor_seen_at')
                ->update(['vendor_seen_at' => now()]);
        }

        $filtered = $this->filterAssignments($sorted, $answer, $term);

        return view('vendor.portal', [
            'copy' => self::COPY,
            'groups' => $this->groupAssignments($filtered),
            // The ids that carried the "Baru" badge on this rendering.
            'newIds' => $newIds,
            'locale' => app()->getLocale(),
            // The review mode's two facts: the redactor is present when the
            // reader is the Web Manager, and the flag tells the view to
            // hide the vendor's own answer buttons.
            'review' => false,
            'vendor' => null,
            // The tab and search query filters, as the view's active states.
            'tab' => $this->tabKey($answer),
            'cari' => $term,
        ]);
    }

    /**
     * The Web Manager's read of the portal.
     *
     * The representative vendor — the lowest id — stands in for the rows a
     * Web Manager has none of, and the names and the money are redacted
     * before the view is handed anything. The badge is not stamped: the
     * review read is not the vendor's own load, so it must never mark the
     * vendor's rows as seen.
     */
    private function reviewIndex(ReviewMode $review, Request $request): View
    {
        $vendor = VendorReview::representativeVendor();

        $assignments = $vendor === null
            ? collect()
            : VendorReview::assignments($vendor);

        $items = $vendor === null
            ? collect()
            : VendorReview::items($vendor);

        VendorReview::redact($review, $assignments, $items, $vendor);

        // The address is the event's exact venue — free text a person wrote —
        // so the review masks it too, exactly as it already masks the location.
        // The description is free text as well, and the accordion now prints it,
        // so it must be masked in review mode, never leaked.
        foreach ($assignments as $assignment) {
            $event = $assignment->event;

            if ($event === null) {
                continue;
            }

            if ($event->alamat !== null) {
                $event->setAttribute('alamat', $review->labelFor('Alamat', (string) $event->alamat));
            }

            if ($event->deskripsi !== null) {
                $event->setAttribute('deskripsi', $review->labelFor('Deskripsi', (string) $event->deskripsi));
            }
        }

        $answer = $this->answerFromRequest($request);
        $term = $this->cariFromRequest($request);

        $sorted = $this->sortAssignments($assignments);
        $filtered = $this->filterAssignments($sorted, $answer, $term);

        return view('vendor.portal', [
            'copy' => self::COPY,
            'groups' => $this->groupAssignments($filtered),
            // No badge in review mode: the review read never marks the
            // vendor's rows as seen.
            'newIds' => [],
            'locale' => app()->getLocale(),
            'review' => true,
            'vendor' => $vendor,
            'items' => $items,
            'tab' => $this->tabKey($answer),
            'cari' => $term,
        ]);
    }

    /**
     * The assignments in page order: soonest event first, id breaking ties.
     *
     * @param  Collection<int, EventVendor>  $assignments
     * @return Collection<int, EventVendor>
     */
    private function sortAssignments(Collection $assignments): Collection
    {
        return $assignments
            ->sortBy(fn (EventVendor $row): string => sprintf(
                '%s-%012d',
                $row->event?->tanggal_event?->toDateString() ?? '9999-12-31',
                $row->id,
            ))
            ->values();
    }

    /**
     * Group the assignments by their event, preserving the sorted order.
     *
     * @param  Collection<int, EventVendor>  $rows
     * @return Collection<int, array{event: Event|null, rows: Collection<int, EventVendor>}>
     */
    private function groupAssignments(Collection $rows): Collection
    {
        return $rows
            ->groupBy('event_id')
            ->map(fn (Collection $rows): array => [
                'event' => $rows->first()->event,
                'rows' => $rows,
            ])
            ->values();
    }

    /**
     * The vendor's own answer the active tab stands for, or null for All.
     *
     * An unknown tab — a stale link — falls back to All, exactly as the
     * catalogue's `?kategori=` filter falls back to "Semua".
     */
    private function answerFromRequest(Request $request): ?KonfirmasiVendor
    {
        $tab = $request->query('tab');

        if (! is_string($tab)) {
            return null;
        }

        return match (mb_strtolower(trim($tab))) {
            'pending' => KonfirmasiVendor::Menunggu,
            'available' => KonfirmasiVendor::Tersedia,
            'unavailable' => KonfirmasiVendor::TidakTersedia,
            default => null,
        };
    }

    /**
     * The search term, trimmed, or null when the field is empty.
     */
    private function cariFromRequest(Request $request): ?string
    {
        $cari = $request->query('cari');

        if (! is_string($cari)) {
            return null;
        }

        $cari = trim($cari);

        return $cari === '' ? null : $cari;
    }

    /**
     * The canonical tab key the view uses for its active states.
     */
    private function tabKey(?KonfirmasiVendor $answer): string
    {
        return match ($answer) {
            KonfirmasiVendor::Menunggu => 'pending',
            KonfirmasiVendor::Tersedia => 'available',
            KonfirmasiVendor::TidakTersedia => 'unavailable',
            default => 'all',
        };
    }

    /**
     * Narrow the assignments by the tab answer and the search term.
     *
     * The search matches the event's name, location or address,
     * case-insensitively; the tab narrows to one vendor answer. Both compose.
     *
     * @param  Collection<int, EventVendor>  $rows
     * @return Collection<int, EventVendor>
     */
    private function filterAssignments(Collection $rows, ?KonfirmasiVendor $answer, ?string $term): Collection
    {
        return $rows
            ->filter(fn (EventVendor $row): bool => $this->matchesRow($row, $answer, $term))
            ->values();
    }

    /**
     * Whether one assignment survives the tab and search filters.
     */
    private function matchesRow(EventVendor $row, ?KonfirmasiVendor $answer, ?string $term): bool
    {
        if (
            $answer !== null
            && ($row->konfirmasi ?? KonfirmasiVendor::Menunggu) !== $answer
        ) {
            return false;
        }

        if ($term === null) {
            return true;
        }

        $event = $row->event;
        $field = mb_strtolower($term);

        return mb_stripos((string) $event?->nama_event, $field) !== false
            || mb_stripos((string) $event?->lokasi, $field) !== false
            || mb_stripos((string) $event?->alamat, $field) !== false;
    }

    /**
     * The vendor confirms it is available for the assignment.
     *
     * The staff/owner decision is not touched: the vendor's answer is stored
     * beside it, exactly as the row was given to it.
     */
    public function konfirmasi(Request $request): RedirectResponse
    {
        $account = $this->portalAccount($request);
        $penugasan = $this->penugasan($request, $account);

        DB::transaction(function () use ($account, $penugasan): void {
            $before = $this->auditPayload($penugasan);

            $penugasan->konfirmasi = KonfirmasiVendor::Tersedia;
            $penugasan->catatan_vendor = null;
            $penugasan->dikonfirmasi_pada = now();
            $penugasan->save();

            AuditLogger::record(
                $account,
                'ubah',
                'event_vendor',
                $penugasan->getKey(),
                $before,
                $this->auditPayload($penugasan),
            );
        });

        return $this->backToPortal($request, 'confirmed');
    }

    /**
     * The vendor declines the assignment, with its own note.
     *
     * The note is required: a refusal without a reason leaves staff with
     * nothing to act on. It is `catatan_vendor`, never the staff-facing
     * `alasan_penolakan`.
     */
    public function tolak(Request $request): RedirectResponse
    {
        $account = $this->portalAccount($request);
        // The ownership gate runs before the rules: a row that belongs to
        // another vendor answers 403, not a validation error.
        $penugasan = $this->penugasan($request, $account);

        $validated = $request->validate([
            'catatan_vendor' => ['required', 'string', 'max:500'],
        ], [
            'catatan_vendor.required' => self::COPY['noteError']['id'],
            'catatan_vendor.string' => 'Catatan tidak valid',
            'catatan_vendor.max' => self::COPY['noteError']['id'],
        ]);

        DB::transaction(function () use ($account, $penugasan, $validated): void {
            $before = $this->auditPayload($penugasan);

            $penugasan->konfirmasi = KonfirmasiVendor::TidakTersedia;
            $penugasan->catatan_vendor = (string) $validated['catatan_vendor'];
            $penugasan->dikonfirmasi_pada = now();
            $penugasan->save();

            AuditLogger::record(
                $account,
                'ubah',
                'event_vendor',
                $penugasan->getKey(),
                $before,
                $this->auditPayload($penugasan),
            );
        });

        return $this->backToPortal($request, 'declined');
    }

    /**
     * Return to the portal keeping the active tab and search, with a short
     * notice of what just changed.
     *
     * The confirm and decline forms carry the current `tab` and `cari` as
     * hidden inputs, so a triage session keeps its place in the list instead
     * of resetting to "All" after every answer.
     */
    private function backToPortal(Request $request, string $result): RedirectResponse
    {
        return redirect()->route('vendor.dashboard', array_filter([
            'tab' => $request->input('tab'),
            'cari' => $request->input('cari'),
        ]))->with('notice', self::COPY['notice'.ucfirst($result)]);
    }

    /**
     * The signed-in vendor account, or 403.
     *
     * Two facts, both required: the role, and a vendor record behind it. An
     * account whose role is Vendor but whose pointer is null has nothing to
     * show, and shows nothing.
     */
    private function portalAccount(Request $request): User
    {
        $account = $request->user();

        abort_unless(
            $account instanceof User
                && $account->role() === Role::Vendor
                && $account->vendor_id !== null,
            403,
        );

        return $account;
    }

    /**
     * The assignment the request names, resolved against this vendor.
     *
     * The row is loaded unscoped and then checked, so a row that exists but
     * belongs to another vendor answers 403 (a refusal), while an id that
     * names nothing answers 404. A scoped lookup would answer 404 to both and
     * hide the difference between "not yours" and "not there".
     */
    private function penugasan(Request $request, User $account): EventVendor
    {
        $id = $request->route('penugasan');

        $penugasan = is_numeric($id) ? EventVendor::query()->find((int) $id) : null;

        abort_if($penugasan === null, 404);

        abort_unless($penugasan->vendor_id === $account->vendor_id, 403);

        return $penugasan;
    }

    /**
     * The audited facts of one assignment, in a stable order.
     *
     * The staff decision is part of the row's story and is recorded unchanged
     * — the vendor's answer sits beside it, never over it.
     *
     * @return array<string, mixed>
     */
    private function auditPayload(EventVendor $penugasan): array
    {
        return [
            'id_event_vendor' => $penugasan->getKey(),
            'id_event' => $penugasan->event_id,
            'id_vendor' => $penugasan->vendor_id,
            'id_kebutuhan' => $penugasan->kebutuhan_event_id,
            'status_vendor' => $penugasan->status_vendor->value,
            'konfirmasi' => $penugasan->konfirmasi?->value,
            'catatan_vendor' => $penugasan->catatan_vendor,
            'dikonfirmasi_pada' => $penugasan->dikonfirmasi_pada?->toIso8601String(),
        ];
    }
}
