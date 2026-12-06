<?php

namespace App\Http\Controllers\Public;

use App\Audit\AuditLogger;
use App\Enums\CatalogItemType;
use App\Enums\JenisAcara;
use App\Enums\OrderKind;
use App\Enums\Role;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\CatalogItem;
use App\Models\CatalogPackage;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The booking form (concept/pages/booking.md).
 *
 * The gate is a screen, not a middleware: `/booking` stays open, so a Guest
 * sees the alert with the two links instead of a bare redirect, and a signed-in
 * account that is not a Client sees why the form is not for them. The refusal
 * lives on the POST.
 *
 * The submission writes the order, its lines and the audit row in one
 * transaction: an order that was never audited is exactly what the audit log
 * exists to prevent.
 */
class BookingController extends PublicController
{
    /**
     * The bilingual copy of the booking screens.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'title' => [
            'id' => 'Pemesanan',
            'en' => 'Booking',
        ],
        'subline' => [
            'id' => 'Kirim kebutuhan acara Anda; tim kami akan menindaklanjuti.',
            'en' => 'Send your event needs; our team will follow up.',
        ],
        'gate.guest' => [
            'id' => 'Pemesanan tersedia untuk akun Client yang terdaftar — masuk, atau daftar dulu.',
            'en' => 'Booking is for registered Client accounts — sign in, or register first.',
        ],
        'gate.signIn' => [
            'id' => 'Masuk',
            'en' => 'Sign in',
        ],
        'gate.register' => [
            'id' => 'Daftar',
            'en' => 'Register',
        ],
        'gate.role' => [
            'id' => 'Formulir pemesanan hanya untuk akun Client.',
            'en' => 'The booking form belongs to Client accounts.',
        ],
        'gate.dashboard' => [
            'id' => 'Ke dashboard Anda',
            'en' => 'Go to your dashboard',
        ],
        'field.jenis_acara' => [
            'id' => 'Jenis acara',
            'en' => 'Event type',
        ],
        'field.tanggal_acara' => [
            'id' => 'Tanggal acara',
            'en' => 'Event date',
        ],
        'field.lokasi' => [
            'id' => 'Lokasi acara',
            'en' => 'Event location',
        ],
        'field.items' => [
            'id' => 'Kebutuhan layanan — opsional',
            'en' => 'Service needs — optional',
        ],
        'field.jumlah' => [
            'id' => 'Jumlah',
            'en' => 'Quantity',
        ],
        'field.keterangan' => [
            'id' => 'Informasi tambahan — opsional',
            'en' => 'Additional information — optional',
        ],
        'contact.email' => [
            'id' => 'Email',
            'en' => 'Email',
        ],
        'contact.telepon' => [
            'id' => 'Telepon',
            'en' => 'Phone',
        ],
        'items.empty' => [
            'id' => 'Belum ada item katalog — tim akan menanyakannya saat konfirmasi.',
            'en' => 'No catalogue item yet — the team will ask about it at confirmation.',
        ],
        'summary' => [
            'id' => 'Ringkasan pilihan',
            'en' => 'Selection summary',
        ],
        'summary.empty' => [
            'id' => 'Belum ada item dipilih.',
            'en' => 'No item selected yet.',
        ],
        'summary.total' => [
            'id' => 'Perkiraan total',
            'en' => 'Estimated total',
        ],
        'submit' => [
            'id' => 'Kirim',
            'en' => 'Send',
        ],
    ];

    /**
     * The booking screen — the form for a Client, the gate for everyone else.
     */
    public function create(Request $request): View
    {
        $client = $request->user();

        if ($client === null) {
            return $this->gate($request, 'guest');
        }

        if ($client->role() !== Role::Client) {
            return $this->gate($request, 'role');
        }

        $packages = $this->approvedPackages();
        $selected = $this->selectedPackages($request, $packages);

        $singles = $this->approvedSingles();
        $selectedSingles = $this->selectedSingles($request, $singles);

        $quantities = $this->quantities($request);

        return $this->publicView('public.booking.form', [
            'english' => $this->copy(),
            // The English companion of a failed field is resolved from the
            // stable copy keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'englishErrors' => StoreBookingRequest::englishMessages(session(StoreBookingRequest::FAILURE_KEYS, [])),
            'jenisAcara' => JenisAcara::cases(),
            'packages' => $packages,
            'selected' => $selected,
            'singles' => $singles,
            'selectedSingles' => $selectedSingles,
            'quantities' => $quantities,
            'estimate' => $this->estimate($selected, $selectedSingles, $quantities),
            // The account's own details, as text: the form never accepts them
            // from the payload.
            'email' => $client->email,
            'telepon' => $client->telepon,
            'title' => 'Pemesanan — PT Tenda Roder Indonesia',
            'description' => 'Pesan tenda roder dan perlengkapan event Anda kepada PT Tenda Roder Indonesia.',
            'canonical' => route('booking'),
        ]);
    }

    /**
     * Create the order the request describes.
     *
     * The refusal lives here, on the submit, because the gate is a screen and
     * not middleware: a Guest is sent to the sign-in page with the intended
     * URL stored, so the visitor lands back on the form.
     *
     * The payload is resolved after that refusal, so the request's own
     * authorisation answers 403 for a signed-in account that is not a Client,
     * and its rules answer for the fields. The lines stored are exactly the
     * approved packages it saw. The order row, its lines and the audit row
     * commit together or not at all.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user() === null) {
            return redirect()->guest(route('login'));
        }

        $booking = app(StoreBookingRequest::class);

        $client = Auth::user();

        $order = DB::transaction(function () use ($booking, $client): Order {
            $order = Order::create([
                // The kind comes from the route the request came through, and
                // the Client is the signed-in account: neither is ever read
                // from the payload.
                'jenis' => OrderKind::Pemesanan,
                'client_id' => $client->id,
                'jenis_acara' => JenisAcara::from((string) $booking->input('jenis_acara')),
                'tanggal_acara' => (string) $booking->input('tanggal_acara'),
                'lokasi' => (string) $booking->input('lokasi'),
                'keterangan' => $booking->input('keterangan'),
            ]);

            // The status is the column's own default, and a column default is
            // the database's: the model instance does not know it until the
            // row is read back. The audit row carries the stored status, so
            // the instance is refreshed before the payload is built.
            $order->refresh();

            foreach ($booking->packages() as $package) {
                // The line freezes what the Client saw: the name, the tier and
                // the price of the package as it stands now. The quantity is
                // the posted one, and a package line that posts none keeps the
                // one it always had.
                $order->items()->create([
                    'catalog_package_id' => $package->id,
                    'nama_item' => $package->item->nama,
                    'tier' => $package->tier,
                    'harga_contoh' => $package->harga,
                    'jumlah' => $booking->quantity($package->id),
                ]);
            }

            foreach ($booking->singles() as $item) {
                // An a la carte line names the item and no package: the
                // snapshot is the item's own name and price, and the quantity
                // is the posted one. The catalogue may move on; the line does
                // not follow it.
                $order->items()->create([
                    'catalog_item_id' => $item->id,
                    'catalog_package_id' => null,
                    'nama_item' => $item->nama,
                    'tier' => null,
                    'harga_contoh' => $item->harga,
                    'jumlah' => $booking->quantity($item->id),
                ]);
            }

            // The vocabulary is closed: a creation is `buat` on the `event`
            // entity, keyed by the order's own id.
            AuditLogger::record($client, 'buat', 'event', $order->id, null, $this->orderPayload($order));

            return $order;
        });

        // The toast is rendered by the Client dashboard (Task 33); the flash
        // is set here, so the screen that shows it never has to guess.
        return redirect()->route('client.dashboard')->with('order_created', $order->id);
    }

    /**
     * The gate screen.
     *
     * The session remembers the page the visitor came from, so the sign-in
     * page honours it and the visitor lands back on the form
     * (concept/pages/signin-register.md:16).
     *
     * @param  'guest'|'role'  $mode
     */
    private function gate(Request $request, string $mode): View
    {
        $request->session()->put('url.intended', $request->getRequestUri());

        return $this->publicView('public.booking.gate', [
            'english' => $this->copy(),
            'mode' => $mode,
            'intended' => $request->getRequestUri(),
            'title' => 'Pemesanan — PT Tenda Roder Indonesia',
            'description' => 'Kirim kebutuhan acara Anda kepada PT Tenda Roder Indonesia.',
            'canonical' => route('booking'),
        ]);
    }

    /**
     * The copy of the booking screens: the screen's own lines and the note the
     * two forms share.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function copy(): array
    {
        return array_merge(self::COPY, [
            // The shared note lives in the request's copy map, so the two
            // forms can never word it differently.
            'contact' => StoreBookingRequest::ORDER_FIELD_COPY['contact'],
        ]);
    }

    /**
     * The approved catalogue packages the checklist offers — one line per
     * tier, the items in their editorial order and the tiers in the Basic /
     * Standard / Premium order.
     *
     * @return Collection<int, CatalogPackage>
     */
    private function approvedPackages(): Collection
    {
        $items = CatalogItem::disetujui()
            ->with('packages')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $packages = new Collection;

        foreach ($items as $item) {
            foreach ($this->urutkanPaket($item->packages) as $package) {
                $package->setRelation('item', $item);
                $packages->put($package->id, $package);
            }
        }

        return $packages;
    }

    /**
     * Sort an item's packages into the Basic / Standard / Premium order.
     *
     * @param  Collection<int, CatalogPackage>  $packages
     * @return Collection<int, CatalogPackage>
     */
    private function urutkanPaket(Collection $packages): Collection
    {
        return $packages->sortBy(fn (CatalogPackage $package): int => $package->harga);
    }

    /**
     * The approved single items the checklist offers a la carte — one line
     * each, in the catalogue's editorial order.
     *
     * A single item prices through its own `harga` and carries no tiers, so
     * it is one line with a quantity rather than a line per size.
     *
     * @return Collection<int, CatalogItem>
     */
    private function approvedSingles(): Collection
    {
        return CatalogItem::disetujui()
            ->where('jenis', CatalogItemType::Satuan)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->keyBy('id');
    }

    /**
     * The packages the form shows as chosen.
     *
     * After a failed submit the Client's own choices are kept; on the first
     * visit the catalogue's "Pesan" link names the item, and the form checks
     * that item's first (cheapest) size and nothing else.
     *
     * @param  Collection<int, CatalogPackage>  $packages
     * @return Collection<int, CatalogPackage>
     */
    private function selectedPackages(Request $request, Collection $packages): Collection
    {
        $old = $request->old('items');

        if (is_array($old)) {
            return $packages->only($old);
        }

        $slug = $request->query('item');

        if (! is_string($slug) || $slug === '') {
            return new Collection;
        }

        $package = $packages->first(fn (CatalogPackage $package): bool => $package->item->slug === $slug);

        return $package === null ? new Collection : new Collection([$package->id => $package]);
    }

    /**
     * The single items the form shows as chosen.
     *
     * The same contract as the packages: a failed submit keeps the Client's
     * own choices, and the catalogue's "Pesan" link checks the item it names
     * when that item is a single.
     *
     * @param  Collection<int, CatalogItem>  $singles
     * @return Collection<int, CatalogItem>
     */
    private function selectedSingles(Request $request, Collection $singles): Collection
    {
        $old = $request->old('satuan');

        if (is_array($old)) {
            return $singles->only($old);
        }

        $slug = $request->query('item');

        if (! is_string($slug) || $slug === '') {
            return new Collection;
        }

        $item = $singles->first(fn (CatalogItem $item): bool => $item->slug === $slug);

        return $item === null ? new Collection : new Collection([$item->id => $item]);
    }

    /**
     * The quantities the payload posted, keyed by the id they were posted
     * under.
     *
     * The map is keyed by package id and item id; the form's summary reads it
     * so the figure it shows is the figure the order will store. A line the
     * Client left out is absent here and defaults to one.
     *
     * @return array<int, int>
     */
    private function quantities(Request $request): array
    {
        $raw = $request->old('jumlah');

        if (! is_array($raw)) {
            return [];
        }

        $quantities = [];

        foreach ($raw as $id => $value) {
            if (is_numeric($id) && is_numeric($value)) {
                $quantities[(int) $id] = (int) $value;
            }
        }

        return $quantities;
    }

    /**
     * The estimate of the chosen lines.
     *
     * The sum is the order's own method, read over the same snapshot prices
     * the order will store: the figure on the form is the figure the queue
     * reads. A package line and a single line each contribute their posted
     * quantity, defaulting to one.
     *
     * @param  Collection<int, CatalogPackage>  $packages
     * @param  Collection<int, CatalogItem>  $singles
     * @param  array<int, int>  $quantities
     */
    private function estimate(Collection $packages, Collection $singles, array $quantities): int
    {
        $order = new Order;

        $lines = [];

        foreach ($packages as $package) {
            $lines[] = new OrderItem([
                'nama_item' => $package->item->nama,
                'tier' => $package->tier,
                'harga_contoh' => $package->harga,
                'jumlah' => $quantities[$package->id] ?? 1,
            ]);
        }

        foreach ($singles as $item) {
            $lines[] = new OrderItem([
                'nama_item' => $item->nama,
                'tier' => null,
                'harga_contoh' => $item->harga,
                'jumlah' => $quantities[$item->id] ?? 1,
            ]);
        }

        $order->setRelation('items', new Collection($lines));

        return $order->estimasi();
    }

    /**
     * The facts of the order an audit row carries.
     *
     * Only non-secret facts reach the payload: it is stored verbatim, so no
     * credential may ever be written to it. The Client's id is the
     * submitting account's own, and the payload never names another.
     *
     * @return array<string, mixed>
     */
    private function orderPayload(Order $order): array
    {
        return [
            'id_pesanan' => $order->id,
            'jenis' => $order->jenis->value,
            'status_pesanan' => $order->status->value,
            'jenis_acara' => $order->jenis_acara?->value,
            'tanggal_acara' => $order->tanggal_acara?->toDateString(),
            'lokasi' => $order->lokasi,
            'keterangan' => $order->keterangan,
            'client_id' => $order->client_id,
        ];
    }
}
