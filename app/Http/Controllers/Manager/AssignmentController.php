<?php

namespace App\Http\Controllers\Manager;

use App\Enums\KonfirmasiVendor;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\EventVendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Manager — the order-confirmation screen (owner decision 2026-11-09).
 *
 * The Manager is the liaison to the customer: this screen mirrors the vendor
 * portal's assignment UI across every vendor. The tabs filter by the vendor's
 * own answer (`konfirmasi`) — Pending = Menunggu, Available = Tersedia,
 * Unavailable = Tidak Tersedia, All = no filter — and the search matches the
 * event name, its location (`lokasi`/`alamat`) and the supplying vendor's
 * name.
 *
 * The screen is read-only by design. The vendor's answer is the vendor's own
 * (the portal's POSTs), and the staff/owner decision is the Owner's. The
 * Manager may not impersonate either, so there are no confirm/decline forms
 * here — only the two status chips beside every row.
 */
class AssignmentController extends Controller
{
    /**
     * The longest search term the screen accepts.
     */
    private const MAX_SEARCH_LENGTH = 255;

    /**
     * The tab mapping, the vendor portal's exact one: each key resolves to the
     * vendor answer it shows, and `all` shows everything. An unknown tab falls
     * back to `all` (a crafted `?tab=wat` widens the list instead of emptying
     * it).
     *
     * @var array<string, KonfirmasiVendor|null>
     */
    private const TABS = [
        'all' => null,
        'pending' => KonfirmasiVendor::Menunggu,
        'available' => KonfirmasiVendor::Tersedia,
        'unavailable' => KonfirmasiVendor::TidakTersedia,
    ];

    /**
     * Every string the screen renders, Indonesian first, English second.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'title' => ['id' => 'Konfirmasi Pesanan', 'en' => 'Order confirmations'],
        'lede' => [
            'id' => 'Seluruh konfirmasi vendor, lintas vendor. Periksa jawaban setiap vendor pada event Anda.',
            'en' => 'Every vendor confirmation, across all vendors. Review each vendor\'s answer on your events.',
        ],
        'back' => ['id' => 'Kembali ke dasbor', 'en' => 'Back to dashboard'],
        'emptyAll' => ['id' => 'Belum ada penugasan vendor.', 'en' => 'No vendor assignments yet.'],
        'emptyTab' => [
            'id' => 'Tidak ada penugasan pada tab ini.',
            'en' => 'No assignments in this tab.',
        ],
        'emptySearch' => [
            'id' => 'Tidak ada penugasan yang cocok dengan pencarian Anda.',
            'en' => 'No assignments match your search.',
        ],
        'noEvent' => ['id' => 'Event tidak tersedia', 'en' => 'Event unavailable'],
        'dateLabel' => ['id' => 'Tanggal', 'en' => 'Date'],
        'timeLabel' => ['id' => 'Jam', 'en' => 'Time'],
        'locationLabel' => ['id' => 'Lokasi', 'en' => 'Location'],
        'descriptionLabel' => ['id' => 'Deskripsi', 'en' => 'Description'],
        'accordionDetail' => ['id' => 'Rincian', 'en' => 'Details'],
        'colNeed' => ['id' => 'Kebutuhan', 'en' => 'Need'],
        'colQuantity' => ['id' => 'Jumlah', 'en' => 'Quantity'],
        'colStaff' => ['id' => 'Keputusan staff', 'en' => 'Staff decision'],
        'colAnswer' => ['id' => 'Konfirmasi vendor', 'en' => 'Vendor answer'],
        'colVendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'colNoteHeading' => ['id' => 'Catatan vendor', 'en' => 'Vendor note'],
        'tabAll' => ['id' => 'Semua', 'en' => 'All'],
        'tabPending' => ['id' => 'Menunggu', 'en' => 'Pending'],
        'tabAvailable' => ['id' => 'Tersedia', 'en' => 'Available'],
        'tabUnavailable' => ['id' => 'Tidak Tersedia', 'en' => 'Unavailable'],
        'tabsLabel' => ['id' => 'Filter status', 'en' => 'Filter by status'],
        'searchLabel' => ['id' => 'Cari', 'en' => 'Search'],
        'searchPlaceholder' => [
            'id' => 'Nama event, lokasi, atau nama vendor…',
            'en' => 'Event name, location, or vendor name…',
        ],
        'apply' => ['id' => 'Terapkan', 'en' => 'Apply'],
        'reset' => ['id' => 'Reset', 'en' => 'Reset'],
        'noVendor' => ['id' => 'Tanpa vendor', 'en' => 'No vendor'],
    ];

    /**
     * The screen.
     *
     * Read is authorised here, on the server, on every request: the
     * `read-module` gate with the Vendor module answers 403 for a Staff account
     * whose Manager has not granted the vendor module, and for a Client. There
     * are no POSTs: the Manager monitors, it never answers as the vendor or
     * decides as the Owner.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Vendor);

        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch)
            ? Str::substr(trim($rawSearch), 0, self::MAX_SEARCH_LENGTH)
            : '';

        $rawTab = $request->query('tab', 'all');
        $tab = is_string($rawTab) && array_key_exists($rawTab, self::TABS) ? $rawTab : 'all';
        $filter = self::TABS[$tab];

        $query = EventVendor::query()->with(['event', 'need', 'vendor']);

        if ($filter !== null) {
            if ($filter === KonfirmasiVendor::Menunggu) {
                // A null answer is an unanswered assignment — the same
                // `?? Menunggu` default the vendor portal renders, so the
                // Pending tab shows both.
                $query->where(fn ($q) => $q
                    ->whereNull('konfirmasi')
                    ->orWhere('konfirmasi', $filter));
            } else {
                $query->where('konfirmasi', $filter);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->whereHas('event', function ($eq) use ($search): void {
                    $eq->where('nama_event', 'like', '%'.$search.'%')
                        ->orWhere('lokasi', 'like', '%'.$search.'%')
                        ->orWhere('alamat', 'like', '%'.$search.'%');
                })->orWhereHas('vendor', function ($vq) use ($search): void {
                    $vq->where('nama_vendor', 'like', '%'.$search.'%');
                });
            });
        }

        $rows = $query->get();

        // The event's date decides the order — soonest first — and the row id
        // breaks a tie so two needs of one event keep a stable order.
        $sorted = $rows
            ->sortBy(fn (EventVendor $row): string => sprintf(
                '%s-%012d',
                $row->event?->tanggal_event?->toDateString() ?? '9999-12-31',
                $row->id,
            ))
            ->values();

        /** @var \Illuminate\Support\Collection<int, array{event: \App\Models\Event|null, rows: \Illuminate\Support\Collection<int, EventVendor>}> $groups */
        $groups = $sorted
            ->groupBy('event_id')
            ->map(fn ($rows): array => [
                'event' => $rows->first()->event,
                'rows' => $rows,
            ])
            ->values();

        return view('manager.assignments.index', [
            'copy' => self::COPY,
            'groups' => $groups,
            'tabs' => self::TABS,
            'tab' => $tab,
            'search' => $search,
            'locale' => app()->getLocale(),
        ]);
    }
}
