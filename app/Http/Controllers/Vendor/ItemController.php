<?php

namespace App\Http\Controllers\Vendor;

use App\Audit\AuditLogger;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveCatalogItemRequest;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\User;
use App\Support\CatalogMedia;
use App\Support\ReviewMode;
use App\Support\VendorReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Vendor — the vendor's own catalogue items (`/vendor/items`).
 *
 * The catalogue is vendor-owned (owner decision 2026-11-09): a vendor files
 * the items it supplies from its own portal and edits them here, instead of
 * staff relaying every change. The vendor owns its rows and nothing else — an
 * item belonging to another vendor is not a resource of this route at all.
 *
 * A vendor-created item **goes live at once** (owner decision: "live
 * immediately, reviewed later"): the status is written by the server and no
 * human approved it, so `disetujui_oleh` stays null. The item is deactivated,
 * never destroyed, so the audit log keeps its referent.
 */
class ItemController extends Controller
{
    /**
     * The tone of the status chips: the colour names the locked palette, and
     * the chip always carries its own text, so colour is never the only
     * signal (concept/11-ui-visual-direction.md:263-265).
     *
     * @var array<string, string>
     */
    private const STATUS_TONES = [
        KontenStatus::Draf->value => 'text-ink-70',
        KontenStatus::Menunggu->value => 'text-ink-70',
        KontenStatus::Disetujui->value => 'text-forest',
        KontenStatus::Ditolak->value => 'text-rust',
    ];

    /**
     * The statuses each listing tab shows (owner decision 2026-11-09). This
     * is the vendor's item status, NOT the vendor's answer. An unknown tab
     * is no tab at all: the list widens to All instead of failing.
     *
     * @var array<string, list<string>>
     */
    private const TAB_STATUSES = [
        'konfirmed' => [KontenStatus::Disetujui->value],
        'pending' => [KontenStatus::Menunggu->value, KontenStatus::Draf->value],
        'rejected' => [KontenStatus::Ditolak->value],
    ];

    /**
     * The screens' bilingual copy: one map, one key per unit, read through
     * tval() so no Indonesian literal renders on the English locale.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The list.
        'title' => ['id' => 'Item Katalog Saya', 'en' => 'My catalogue items'],
        'lede' => [
            'id' => 'Item yang Anda sediakan untuk katalog. Item yang Anda simpan langsung tayang dan ditinjau kemudian.',
            'en' => 'The items you supply to the catalogue. What you save goes live at once and is reviewed later.',
        ],
        'empty' => ['id' => 'Belum ada item.', 'en' => 'No items yet.'],
        'addItem' => ['id' => 'Tambah Item', 'en' => 'Add item'],
        'tabAll' => ['id' => 'Semua', 'en' => 'All'],
        'tabKonfirmed' => ['id' => 'Terkonfirmasi', 'en' => 'Confirmed'],
        'tabPending' => ['id' => 'Menunggu', 'en' => 'Pending'],
        'tabRejected' => ['id' => 'Ditolak', 'en' => 'Rejected'],
        'searchLabel' => ['id' => 'Cari', 'en' => 'Search'],
        'searchPlaceholder' => ['id' => 'Cari item…', 'en' => 'Search items…'],
        'colImage' => ['id' => 'Gambar', 'en' => 'Image'],
        'colDescription' => ['id' => 'Deskripsi', 'en' => 'Description'],
        'noImage' => ['id' => 'Tanpa gambar', 'en' => 'No image'],
        'uploadImage' => ['id' => 'Gambar', 'en' => 'Image'],
        'uploadImageHint' => [
            'id' => 'JPEG, PNG, atau WebP, maksimal 5 MB.',
            'en' => 'JPEG, PNG or WebP, up to 5 MB.',
        ],
        'colName' => ['id' => 'Nama', 'en' => 'Name'],
        'colCategory' => ['id' => 'Kategori', 'en' => 'Category'],
        'colJenis' => ['id' => 'Jenis', 'en' => 'Type'],
        'colPrice' => ['id' => 'Harga', 'en' => 'Price'],
        'colAvailability' => ['id' => 'Ketersediaan', 'en' => 'Availability'],
        'colStatus' => ['id' => 'Status', 'en' => 'Status'],
        'colActions' => ['id' => 'Aksi', 'en' => 'Action'],
        'noCategory' => ['id' => 'Tanpa kategori', 'en' => 'Unfiled'],
        'edit' => ['id' => 'Ubah', 'en' => 'Edit'],
        'deactivate' => ['id' => 'Nonaktifkan', 'en' => 'Deactivate'],
        'noticeDeactivated' => ['id' => 'Item dinonaktifkan.', 'en' => 'Item deactivated.'],
        'backToPortal' => ['id' => 'Kembali ke portal', 'en' => 'Back to the portal'],
        // The form.
        'formCreateTitle' => ['id' => 'Tambah Item', 'en' => 'Add item'],
        'formEditTitle' => ['id' => 'Ubah Item', 'en' => 'Edit item'],
        'fieldNama' => ['id' => 'Nama', 'en' => 'Name'],
        'fieldDeskripsi' => ['id' => 'Deskripsi (opsional)', 'en' => 'Description (optional)'],
        'fieldKapasitas' => ['id' => 'Kapasitas (opsional)', 'en' => 'Capacity (optional)'],
        'fieldJenis' => ['id' => 'Jenis', 'en' => 'Type'],
        'fieldHarga' => ['id' => 'Harga', 'en' => 'Price'],
        'fieldHargaHint' => [
            'id' => 'Hanya untuk item satuan: satu angka rupiah.',
            'en' => 'Single items only: one whole rupiah amount.',
        ],
        'fieldKetersediaan' => ['id' => 'Ketersediaan', 'en' => 'Availability'],
        'fieldCategory' => ['id' => 'Kategori', 'en' => 'Category'],
        'fieldNewCategory' => ['id' => 'Kategori baru', 'en' => 'New category'],
        'fieldNewCategoryHint' => [
            'id' => 'Isi ini untuk membuat kategori baru dan langsung memakai item ini di dalamnya.',
            'en' => 'Fill this in to create a new category and file this item under it at once.',
        ],
        'optionUnfiled' => ['id' => '— Tanpa kategori —', 'en' => '— Unfiled —'],
        'fieldPackages' => ['id' => 'Paket', 'en' => 'Packages'],
        'fieldPackagesHint' => [
            'id' => 'Wajib untuk item paket: minimal satu baris ukuran dan harga.',
            'en' => 'Required for a package item: at least one size-and-price row.',
        ],
        'fieldTier' => ['id' => 'Ukuran', 'en' => 'Size'],
        'fieldPackagePrice' => ['id' => 'Harga', 'en' => 'Price'],
        'addPackageRow' => ['id' => 'Tambah baris', 'en' => 'Add row'],
        'removePackageRow' => ['id' => 'Hapus baris', 'en' => 'Remove row'],
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'cancel' => ['id' => 'Batal', 'en' => 'Cancel'],
        'required' => ['id' => 'wajib', 'en' => 'required'],

        // The Web Manager's review mode: the banner the redacted list
        // carries.
        'reviewBanner' => [
            'id' => 'Mode tinjauan — data disamarkan untuk analisis UI/UX.',
            'en' => 'Review mode — data is redacted for UI/UX analysis.',
        ],
    ];

    /**
     * The vendor's own items.
     *
     * A Web Manager reads the same list in review mode: the representative
     * vendor's items, with the names and the prices redacted, and without the
     * edit and deactivate controls — the item register is operational data,
     * and that role never writes it.
     */
    public function index(Request $request): View
    {
        $account = $request->user();
        $review = ReviewMode::for($account);

        if ($review !== null) {
            return $this->reviewIndex($review);
        }

        $account = $this->portalAccount($request);

        $tab = $this->tab($request);
        $cari = (string) $request->query('cari', '');

        $items = CatalogItem::query()
            ->where('vendor_id', $account->vendor_id)
            ->with(['category', 'packages', 'media'])
            ->when($tab !== '', fn ($query) => $query->whereIn('status', self::TAB_STATUSES[$tab]))
            ->when($cari !== '', fn ($query) => $query->where(function ($sub) use ($cari): void {
                $like = '%'.$cari.'%';
                $sub->where('nama', 'like', $like)
                    ->orWhere('deskripsi', 'like', $like)
                    ->orWhereHas('category', fn ($cq) => $cq->where('nama', 'like', $like));
            }))
            ->orderByDesc('id')
            ->get();

        return view('vendor.items.index', $this->indexData($items, $tab, $cari, false));
    }

    /**
     * The Web Manager's read of the item register.
     *
     * The representative vendor — the lowest id — stands in for the rows a
     * Web Manager has none of, and the names and the prices are redacted
     * before the view is handed anything.
     */
    private function reviewIndex(ReviewMode $review): View
    {
        $vendor = VendorReview::representativeVendor();

        $items = $vendor === null
            ? collect()
            : VendorReview::items($vendor);

        VendorReview::redact($review, collect(), $items, $vendor);

        return view('vendor.items.index', $this->indexData($items, '', '', true));
    }

    /**
     * The empty form, filed under the active categories.
     */
    public function create(Request $request): View
    {
        $this->portalAccount($request);

        return view('vendor.items.form', $this->formData());
    }

    /**
     * File the item the request describes.
     *
     * The supplier and the governance are the server's: `vendor_id` is forced
     * from the signed-in vendor's record (a payload that names one is
     * ignored), and the item is written live.
     */
    public function store(SaveCatalogItemRequest $request): RedirectResponse
    {
        $account = $this->portalAccount($request);

        DB::transaction(function () use ($request, $account): void {
            $item = new CatalogItem;
            $item->fill($request->itemAttributes());

            // The supplier is forced server-side from the signed-in vendor's
            // own record. The payload's `vendor_id` is never read here, so a
            // craft that posts someone else's id files the item under this
            // vendor's name and is silently ignored.
            $item->vendor_id = $account->vendor_id;

            $item->category_id = $this->categoryId($request, $account);
            $item->slug = $this->uniqueSlug($request->input('nama'));

            // A vendor-created item goes live at once (owner decision: "live
            // immediately, reviewed later"). `disetujui_oleh` stays null
            // because no human approved it — the row is live by rule, not by
            // decision, and the portal's copy says so.
            $item->status = KontenStatus::Disetujui;
            $item->penulis_id = $account->getKey();
            $item->disetujui_pada = now();
            $item->disetujui_oleh = null;

            if ($request->hasFile('gambar')) {
                $media = CatalogMedia::storeForItem($request->file('gambar'), $account, $item->nama);
                $item->media_id = $media->getKey();
            }

            $item->save();

            $this->syncPackages($item, $request);

            AuditLogger::record($account, 'buat', 'konten', $item->getKey(), null, $this->auditPayload($item));
        });

        return redirect()->route('vendor.items.index');
    }

    /**
     * The form that edits one of this vendor's own items.
     */
    public function edit(Request $request): View
    {
        $account = $this->portalAccount($request);
        $item = $this->ownedItem($request, $account);

        return view('vendor.items.form', $this->formData($item));
    }

    /**
     * Apply the change the request describes.
     *
     * The item is loaded and refused before the payload is read, so another
     * vendor's item is a 404 and never an edited row.
     */
    public function update(SaveCatalogItemRequest $request): RedirectResponse
    {
        $account = $this->portalAccount($request);
        $item = $this->ownedItem($request, $account);

        DB::transaction(function () use ($request, $account, $item): void {
            $before = $this->auditPayload($item);

            $item->fill($request->itemAttributes());

            // Forced server-side exactly as in store(): the payload never
            // sets the supplier.
            $item->vendor_id = $account->vendor_id;

            $item->category_id = $this->categoryId($request, $account);
            $item->slug = $this->uniqueSlug($request->input('nama'), $item->getKey());

            if ($request->hasFile('gambar')) {
                $media = CatalogMedia::storeForItem($request->file('gambar'), $account, $item->nama, $item->media);
                $item->media_id = $media->getKey();
            }

            $item->save();

            $this->syncPackages($item, $request);

            AuditLogger::record($account, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return redirect()->route('vendor.items.index');
    }

    /**
     * Deactivate one of this vendor's own items.
     *
     * The house rule: the row is deactivated, never destroyed. The soft
     * delete keeps the row — and the audit row's referent — in place.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $account = $this->portalAccount($request);
        $item = $this->ownedItem($request, $account);

        DB::transaction(function () use ($account, $item): void {
            $before = $this->auditPayload($item);

            $item->delete();

            AuditLogger::record($account, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return redirect()->route('vendor.items.index', array_filter([
            'tab' => $request->input('tab'),
            'cari' => $request->input('cari'),
        ]))->with('notice', self::COPY['noticeDeactivated']);
    }

    /**
     * The signed-in vendor account, or 403.
     *
     * Mirror of VendorPortalController::portalAccount(): both facts are
     * required — the vendor role, and a vendor record behind it.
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
     * The item the request names, resolved against this vendor.
     *
     * The row is loaded unscoped and then checked: another vendor's item is
     * a **404, not a 403** — it is not a resource of this route at all, and
     * the scoped wording is deliberate, so a vendor cannot even learn that
     * the id exists.
     */
    private function ownedItem(Request $request, User $account): CatalogItem
    {
        $id = $request->route('item');

        $item = is_numeric($id) ? CatalogItem::query()->find((int) $id) : null;

        abort_if($item === null, 404);

        abort_unless($item->vendor_id === $account->vendor_id, 404);

        return $item;
    }

    /**
     * The validated tab the request names, or '' (All) when none or unknown
     * is given — a crafted value widens the list instead of breaking it.
     */
    private function tab(Request $request): string
    {
        $tab = (string) $request->query('tab', '');

        return array_key_exists($tab, self::TAB_STATUSES) ? $tab : '';
    }

    /**
     * The data the listing view renders, shared by the vendor's read and the
     * Web Manager's review-mode read.
     *
     * @return array<string, mixed>
     */
    private function indexData($items, string $tab, string $cari, bool $review): array
    {
        $tabs = [
            '' => self::COPY['tabAll'],
            'konfirmed' => self::COPY['tabKonfirmed'],
            'pending' => self::COPY['tabPending'],
            'rejected' => self::COPY['tabRejected'],
        ];

        return [
            'copy' => self::COPY,
            'items' => $items,
            'statusTones' => self::STATUS_TONES,
            'locale' => app()->getLocale(),
            'review' => $review,
            'tab' => $tab,
            'cari' => $cari,
            'tabs' => $tabs,
        ];
    }

    /**
     * The category the item is filed under: a new one when a name was given,
     * the chosen existing one otherwise, or null (unfiled) when neither was.
     */
    private function categoryId(SaveCatalogItemRequest $request, User $actor): ?int
    {
        $new = $request->newCategoryName();

        if ($new === null) {
            return $request->categoryId();
        }

        $category = new CatalogCategory;
        $category->fill([
            'nama' => $new,
            'slug' => $this->uniqueCategorySlug($new),
            'aktif' => true,
        ]);
        // `created_by_id` is not fillable: the actor is written explicitly,
        // so the register names who opened the category.
        $category->created_by_id = $actor->getKey();
        $category->save();

        return $category->getKey();
    }

    /**
     * Replace the item's packages with the repeater's rows.
     *
     * A package item carries the rows; a single item carries none at all, so
     * any tier left behind is removed.
     */
    private function syncPackages(CatalogItem $item, SaveCatalogItemRequest $request): void
    {
        $item->packages()->delete();

        if ($item->jenis !== CatalogItemType::Paket) {
            return;
        }

        foreach ($request->packageRows() as $row) {
            $item->packages()->create([
                'tier' => $row['tier'],
                'harga' => $row['harga'],
            ]);
        }
    }

    /**
     * A slug from the name, unique across the table — including the
     * soft-deleted rows, whose slug the unique index still holds.
     */
    private function uniqueSlug(?string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) $name) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while ($this->slugTaken($slug, $ignoreId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    private function slugTaken(string $slug, ?int $ignoreId): bool
    {
        return CatalogItem::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    /**
     * A slug from the category name, uniquified with a numeric suffix when
     * the base is already taken.
     */
    private function uniqueCategorySlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $suffix = 2;

        while (CatalogCategory::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * The item's audited facts, in the ratified order.
     *
     * One home: create, update and deactivate all send this payload, so the
     * audit row's shape cannot drift. The package rows are never audited —
     * they follow the item.
     *
     * @return array<string, mixed>
     */
    private function auditPayload(CatalogItem $item): array
    {
        return [
            'nama' => $item->nama,
            'slug' => $item->slug,
            'jenis' => $item->jenis?->value,
            'harga' => $item->harga,
            'vendor_id' => $item->vendor_id,
            'category_id' => $item->category_id,
            'ketersediaan' => $item->ketersediaan?->value,
            'status' => $item->status?->value,
        ];
    }

    /**
     * The data the form renders.
     *
     * @return array<string, mixed>
     */
    private function formData(?CatalogItem $item = null): array
    {
        $categories = CatalogCategory::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        // The vendor picks from the active tabs, but an item already filed
        // under a since-retired tab keeps it in the list rather than being
        // silently unfiled on the next save.
        if ($item?->category_id !== null && ! $categories->contains('id', $item->category_id)) {
            $categories->push($item->category);
        }

        return [
            'copy' => self::COPY,
            'locale' => app()->getLocale(),
            'item' => $item,
            'categories' => $categories,
            'action' => $item === null
                ? route('vendor.items.create')
                : route('vendor.items.update', $item->getKey()),
            'cancelRoute' => route('vendor.items.index'),
        ];
    }
}
