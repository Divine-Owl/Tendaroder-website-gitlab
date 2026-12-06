<?php

namespace App\Http\Controllers\Order;

use App\Audit\AuditLogger;
use App\Enums\EventStatus;
use App\Enums\Module;
use App\Enums\OrderKind;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Order\OrderNoteRequest;
use App\Http\Requests\Order\RejectOrderRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Order;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The order queue — every Client booking and consultation in one register
 * (concept/pages/inquiry-management.md).
 *
 * Read is authorised on every GET by the same gate the event list uses: a
 * Client account and a Staff account without the event module both get 403,
 * not an empty register.
 *
 * The four decisions (confirm, reject, create the event, complete) are POSTs,
 * each wrapped in a transaction with its audit row. The internal note is also
 * a POST, also wrapped. A second click on an already-decided order is a
 * redirect with no write — the Owner's approval screens set the precedent.
 */
class OrderController extends Controller
{
    /**
     * The list's page size (the house standard).
     */
    private const PER_PAGE = 25;

    /**
     * The longest search term the screen accepts.
     *
     * The client name column is 255 characters wide, so a longer term can
     * never match more than its first 255 and only makes the URL unwieldy.
     */
    private const MAX_SEARCH_LENGTH = 255;

    /**
     * The audit payload key that names an order status value.
     *
     * An order status change and an event status change share the `ubah`
     * action on the same `event` entity, so the payload key is what
     * distinguishes them. A row carrying `id_pesanan` is always an order;
     * a row carrying `id_event` without `id_pesanan` is always an event.
     */
    private const STATUS_KEY = 'status_pesanan';

    /**
     * The screen's bilingual copy: one map, one key per unit. The view reads
     * the line it needs through tval(), so no Indonesian literal renders on
     * the English locale.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The register: the search, the two filters, the apply button.
        'search' => ['id' => 'Cari', 'en' => 'Search'],
        'kind' => ['id' => 'Jenis', 'en' => 'Kind'],
        'apply' => ['id' => 'Terapkan', 'en' => 'Apply'],
        'waiting' => ['id' => 'menunggu', 'en' => 'waiting'],
        // The empty states.
        'pageMissing' => ['id' => 'Halaman ini tidak ada.', 'en' => 'This page does not exist.'],
        'emptyQueue' => ['id' => 'Belum ada pengajuan masuk.', 'en' => 'No inquiries yet.'],
        'emptySearch' => ['id' => 'Tidak ada pengajuan yang cocok.', 'en' => 'No inquiries match your search.'],
        // The pagination.
        'previous' => ['id' => 'Sebelumnya', 'en' => 'Previous'],
        'next' => ['id' => 'Berikutnya', 'en' => 'Next'],
        'pageWord' => ['id' => 'Halaman', 'en' => 'Page'],
        'ofWord' => ['id' => 'dari', 'en' => 'of'],
        // The detail's back link.
        'back' => ['id' => 'Kembali', 'en' => 'Back'],
        'backToList' => ['id' => 'Kembali ke daftar', 'en' => 'Back to the list'],
        // Block 1: the client.
        'clientInfo' => ['id' => 'Data Pemesan', 'en' => 'Client information'],
        'name' => ['id' => 'Nama', 'en' => 'Name'],
        'phone' => ['id' => 'Telepon', 'en' => 'Phone'],
        // Block 2: the event.
        'eventInfo' => ['id' => 'Data Acara', 'en' => 'Event information'],
        'eventType' => ['id' => 'Jenis Acara', 'en' => 'Event type'],
        'eventDate' => ['id' => 'Tanggal Acara', 'en' => 'Event date'],
        'location' => ['id' => 'Lokasi', 'en' => 'Location'],
        'requestedItems' => ['id' => 'Rincian Permintaan', 'en' => 'Requested items'],
        'vendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'keterangan' => ['id' => 'Keterangan', 'en' => 'Additional information'],
        'topic' => ['id' => 'Topik', 'en' => 'Topic'],
        'preferredTime' => ['id' => 'Preferensi Waktu', 'en' => 'Preferred time'],
        'linkedEvent' => ['id' => 'Event Terhubung', 'en' => 'Linked event'],
        // Block 3 and 4: the two histories.
        'statusHistory' => ['id' => 'Riwayat Status', 'en' => 'Status history'],
        'noStatusChange' => ['id' => 'Belum ada perubahan status.', 'en' => 'No status change yet.'],
        'commsHistory' => ['id' => 'Riwayat Komunikasi', 'en' => 'Communication history'],
        'noNotes' => ['id' => 'Belum ada catatan.', 'en' => 'No notes yet.'],
        // Block 5: the action row.
        'actions' => ['id' => 'Tindakan', 'en' => 'Actions'],
        'confirmBody' => ['id' => 'Menyetujui permintaan ini dan melanjutkan ke tahap persiapan.', 'en' => 'Confirm this request and proceed to preparation.'],
        'confirmButton' => ['id' => 'Konfirmasi', 'en' => 'Confirm'],
        'rejectBody' => ['id' => 'Menolak permintaan ini dengan alasan yang akan dicatat.', 'en' => 'Refuse this request with a recorded reason.'],
        'rejectReasonPlaceholder' => ['id' => 'Jelaskan alasan penolakan…', 'en' => 'Explain the reason for rejection…'],
        'createEventBody' => ['id' => 'Membuat event dari permintaan ini. Satu permintaan hanya bisa menjadi satu event.', 'en' => 'Create an event from this request. One request becomes one event only.'],
        'createEventButton' => ['id' => 'Buat Event', 'en' => 'Create event'],
        'completeBody' => ['id' => 'Menandai permintaan ini sebagai selesai.', 'en' => 'Mark this request as complete.'],
        'completeButton' => ['id' => 'Tandai Selesai', 'en' => 'Mark complete'],
        'noteBody' => ['id' => 'Tambahkan catatan internal untuk permintaan ini.', 'en' => 'Add an internal note to this request.'],
        'notePlaceholder' => ['id' => 'Tambahkan catatan…', 'en' => 'Add a note…'],
    ];

    /**
     * The order queue — every booking and consultation, newest first.
     *
     * Read is authorised here, on the server: a Client account and a Staff
     * account whose Manager has not granted the event module both get 403,
     * not an empty list, and a hidden control is never the authority.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Event);

        $rawStatus = $request->query('status', '');
        $status = is_string($rawStatus) ? OrderStatus::tryFrom($rawStatus) : null;

        $rawJenis = $request->query('jenis', '');
        $jenis = is_string($rawJenis) ? OrderKind::tryFrom($rawJenis) : null;

        $rawSearch = $request->query('q', '');
        $search = is_string($rawSearch) ? trim(substr($rawSearch, 0, self::MAX_SEARCH_LENGTH)) : '';

        $orders = Order::query()
            ->with('client')
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($jenis !== null, fn ($q) => $q->where('jenis', $jenis->value))
            ->when($search !== '', function ($q) use ($search): void {
                // Strip a leading `#` so `#12` and `12` both work.
                $term = ltrim($search, '#');

                if (is_numeric($term)) {
                    $q->where('id', (int) $term);
                } else {
                    $q->whereHas('client', fn ($cq) => $cq
                        ->where('nama', 'like', '%'.$term.'%')
                    );
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        // The pending count — how many orders wait for a queue decision.
        //
        // It comes from the same query with nothing filtered: the badge is
        // the queue's standing number ("N menunggu"), never the current
        // filter's count, so a filtered register still says how much is
        // waiting.
        $pendingCount = Order::query()
            ->where('status', OrderStatus::Diajukan)
            ->count();

        return view('inquiries.index', [
            'orders' => $orders,
            'status' => $status,
            'jenis' => $jenis,
            'search' => $search,
            'pendingCount' => $pendingCount,
            'canWrite' => Gate::allows('write-module', Module::Event),
            'monthLabels' => $this->monthLabels(),
            'copy' => self::COPY,
        ]);
    }

    /**
     * The order detail — the full request, the history and the action row.
     */
    public function show(Request $request, Order $order): View
    {
        Gate::authorize('read-module', Module::Event);

        // The detail renders each line's supplying vendor beside its name, so
        // both paths to the item — the a la carte line's own `catalog_item_id`
        // and the package line's package — are eager-loaded, each relation in
        // one query and never one per row.
        $order->load(['client', 'event', 'items.item.vendor', 'items.package.item.vendor']);

        // The status history: the order's own `ubah` rows where the status
        // actually moved.
        $history = AuditLog::query()
            ->where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (AuditLog $log): bool => isset($log->after_value[self::STATUS_KEY]))
            ->values();

        // The internal notes: the order's own `ubah` rows where the payload
        // carries `catatan` — not a status change.
        $notes = AuditLog::query()
            ->where('entity', 'event')
            ->where('entity_id', $order->id)
            ->where('action', 'ubah')
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (AuditLog $log): bool => array_key_exists('catatan', $log->after_value ?? []))
            ->values();

        // The actor names in one query — never a query per row.
        $actorIds = collect([...$history->pluck('actor_id'), ...$notes->pluck('actor_id')])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $actorNames = $actorIds !== []
            ? User::query()->whereIn('id', $actorIds)->pluck('nama', 'id')->all()
            : [];

        return view('inquiries.show', [
            'order' => $order,
            'history' => $history,
            'notes' => $notes,
            'actorNames' => $actorNames,
            // The payload key that carries the status, so the view reads the
            // history's before and after without naming the key itself.
            'statusKey' => self::STATUS_KEY,
            'canWrite' => Gate::allows('write-module', Module::Event),
            // The five precondition flags the view uses to render each button.
            'canConfirm' => $this->canConfirm($order),
            'canReject' => $this->canReject($order),
            'canCreateEvent' => $this->canCreateEvent($order),
            'canComplete' => $this->canComplete($order),
            'monthLabels' => $this->monthLabels(),
            'rupiah' => fn (int $amount): string => Rupiah::format($amount),
            'english' => [],
            'copy' => self::COPY,
        ]);
    }

    /**
     * Confirm the order — move it from Diajukan to Dikonfirmasi.
     *
     * A second click on an already-confirmed order is a redirect with no
     * write: the phase precedent for an already-decided row.
     */
    public function confirm(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        if ($order->status !== OrderStatus::Diajukan) {
            return redirect()->route('inquiries.show', $order);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $order): void {
            $before = [self::STATUS_KEY => $order->status->value];

            $order->update(['status' => OrderStatus::Dikonfirmasi]);

            AuditLogger::record($actor, 'ubah', 'event', $order->id, $before, [
                self::STATUS_KEY => OrderStatus::Dikonfirmasi->value,
            ]);
        });

        return redirect()->route('inquiries.show', $order);
    }

    /**
     * Reject the order — move it from Diajukan to Ditolak with a reason.
     *
     * The reason has already been validated by the request. A second click
     * on an already-rejected order is a redirect with no write.
     */
    public function reject(RejectOrderRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        if ($order->status !== OrderStatus::Diajukan) {
            return redirect()->route('inquiries.show', $order);
        }

        $actor = Auth::user();
        $reason = $request->input('alasan_penolakan');

        DB::transaction(function () use ($actor, $order, $reason): void {
            $before = [self::STATUS_KEY => $order->status->value];

            $order->update([
                'status' => OrderStatus::Ditolak,
                'alasan_penolakan' => $reason,
            ]);

            AuditLogger::record($actor, 'ubah', 'event', $order->id, $before, [
                self::STATUS_KEY => OrderStatus::Ditolak->value,
                'alasan_penolakan' => $reason,
            ]);
        });

        return redirect()->route('inquiries.show', $order);
    }

    /**
     * Turn the confirmed booking into a real event with its needs.
     *
     * Four preconditions are checked server-side — the view renders each
     * button only when its flag is true, but the buttons never replace the
     * server-side authority:
     *   - jenis = pemesanan
     *   - status = Dikonfirmasi
     *   - event_id is null (has not already become an event)
     *   - tanggal_acara and lokasi are present
     *
     * A second click is a redirect with no write.
     */
    public function createEvent(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        if (! $this->canCreateEvent($order)) {
            return redirect()->route('inquiries.show', $order);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $order): void {
            // Build the event name from the JenisAcara label and the Client's
            // name — there is no name field on the booking form, so this is
            // what the spec gives us.
            $jenisLabel = tval($order->jenis_acara->label());

            $event = Event::create([
                'nama_event' => $jenisLabel.' — '.$order->client->nama,
                'tanggal_event' => $order->tanggal_acara,
                'lokasi' => $order->lokasi,
                'status_event' => EventStatus::Direncanakan,
                'client_id' => $order->client_id,
            ]);

            // One need per item, with the snapshot quantity and price.
            foreach ($order->items as $item) {
                $event->needs()->create([
                    'nama_kebutuhan' => $item->nama_item,
                    'jumlah' => $item->jumlah,
                    'harga' => $item->harga_contoh ?? 0,
                ]);
            }

            // The link — the order now knows which event it became.
            $order->update(['event_id' => $event->id]);

            // Two buat rows: one for the event itself, one for the order's
            // link to it. The event's row carries `id_event`; the order's
            // link row carries `id_pesanan` — the discriminator that tells an
            // order row from an event row.
            AuditLogger::record($actor, 'buat', 'event', $event->id, null, [
                'id_event' => $event->id,
                'nama_event' => $event->nama_event,
            ]);

            AuditLogger::record($actor, 'buat', 'event', $order->id, null, [
                'id_pesanan' => $order->id,
                'id_event' => $event->id,
            ]);
        });

        return redirect()->route('inquiries.show', $order);
    }

    /**
     * Mark the order complete.
     *
     * A booking waits for its event to reach Selesai — the event's own
     * status, not a copy of it. A consultation completes directly, with no
     * event required.
     *
     * A second click on an already-completed order is a redirect with no
     * write.
     */
    public function complete(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        // `canComplete()` is a capability question, not an already-decided
        // one: a booking whose event has not finished really is refused, so
        // it answers 403. The status guard below carries the no-op pattern
        // `confirm()`, `reject()` and `createEvent()` follow for an already
        // decided order — a second click is not an error.
        if (! $this->canComplete($order)) {
            abort(403);
        }

        if ($order->status !== OrderStatus::Dikonfirmasi) {
            return redirect()->route('inquiries.show', $order);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $order): void {
            $before = [self::STATUS_KEY => $order->status->value];

            $order->update(['status' => OrderStatus::Selesai]);

            AuditLogger::record($actor, 'ubah', 'event', $order->id, $before, [
                self::STATUS_KEY => OrderStatus::Selesai->value,
            ]);
        });

        return redirect()->route('inquiries.show', $order);
    }

    /**
     * Add an internal note to the order.
     *
     * The note is an `ubah` row whose payload carries `catatan` and no
     * `status_pesanan` — it is not a status change, and it never appears in
     * the status history.
     */
    public function notes(OrderNoteRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('write-module', Module::Event);

        $actor = Auth::user();
        $catatan = $request->input('catatan');

        DB::transaction(function () use ($actor, $order, $catatan): void {
            AuditLogger::record($actor, 'ubah', 'event', $order->id, null, [
                'catatan' => $catatan,
            ]);
        });

        return redirect()->route('inquiries.show', $order);
    }

    // ─────────────────────────────────────────────────────────────────
    // PRECONDITIONS
    // ─────────────────────────────────────────────────────────────────

    /**
     * Whether the order may be confirmed.
     *
     * Only a Diajukan order may move to Dikonfirmasi.
     */
    private function canConfirm(Order $order): bool
    {
        return $order->status === OrderStatus::Diajukan;
    }

    /**
     * Whether the order may be rejected.
     *
     * Only a Diajukan order may be rejected.
     */
    private function canReject(Order $order): bool
    {
        return $order->status === OrderStatus::Diajukan;
    }

    /**
     * Whether the order may become an event.
     *
     * Four conditions must all hold:
     *   - it is a booking (not a consultation)
     *   - it is confirmed
     *   - it has not already become an event
     *   - it has both a date and a location
     */
    private function canCreateEvent(Order $order): bool
    {
        return $order->jenis === OrderKind::Pemesanan
            && $order->status === OrderStatus::Dikonfirmasi
            && $order->event_id === null
            && $order->tanggal_acara !== null
            && $order->lokasi !== null;
    }

    /**
     * Whether the order may be marked complete.
     *
     * A booking requires its event to be Selesai. A consultation requires
     * only that it is confirmed.
     */
    private function canComplete(Order $order): bool
    {
        if ($order->jenis === OrderKind::Konsultasi) {
            return $order->status === OrderStatus::Dikonfirmasi;
        }

        return $order->event_id !== null
            && $order->event->status_event === EventStatus::Selesai
            && $order->status === OrderStatus::Dikonfirmasi;
    }

    // ─────────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────────

    /**
     * The Indonesian long month names, keyed by the English month number.
     *
     * @return array<string, string>
     */
    private function monthLabels(): array
    {
        return [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];
    }
}
