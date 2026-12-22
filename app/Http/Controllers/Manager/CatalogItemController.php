<?php

namespace App\Http\Controllers\Manager;

use App\Audit\AuditLogger;
use App\Enums\CatalogItemType;
use App\Enums\KontenStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveCatalogItemRequest;
use App\Models\CatalogCategory;
use App\Models\CatalogItem;
use App\Models\User;
use App\Models\Vendor;
use App\Support\CatalogMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Manager — the catalogue's items (owner decision 2026-11-09).
 *
 * The Manager owns the catalogue's structure: it files and edits any item,
 * assigns any vendor (or leaves the item company-owned), and may file under
 * any category — active or retired. Every action is behind the
 * `manage-catalog` gate, on the screens and on the POSTs alike.
 *
 * The audit is the vendor portal's: one `buat`/`ubah` row on the `konten`
 * entity, in the same transaction as the change it describes.
 */
class CatalogItemController extends Controller
{
    /**
     * The tone of the status chips, as the vendor portal renders it.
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
     * The screens' bilingual copy.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The list.
        'title' => ['id' => 'Katalog Item', 'en' => 'Catalogue items'],
        'lede' => [
            'id' => 'Seluruh item katalog. Anda dapat mengubah, mengubah vendor, dan mengarsipkan setiap item di sini.',
            'en' => 'Every catalogue item. You may edit, reassign and retire any item here.',
        ],
        'empty' => ['id' => 'Belum ada item.', 'en' => 'No items yet.'],
        'addItem' => ['id' => 'Tambah Item', 'en' => 'Add item'],
        'colName' => ['id' => 'Nama', 'en' => 'Name'],
        'colVendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'colCategory' => ['id' => 'Kategori', 'en' => 'Category'],
        'colJenis' => ['id' => 'Jenis', 'en' => 'Type'],
        'colPrice' => ['id' => 'Harga', 'en' => 'Price'],
        'colStatus' => ['id' => 'Status', 'en' => 'Status'],
        'colActions' => ['id' => 'Aksi', 'en' => 'Action'],
        'noVendor' => ['id' => 'Milik perusahaan', 'en' => 'Company-owned'],
        'noCategory' => ['id' => 'Tanpa kategori', 'en' => 'Unfiled'],
        'edit' => ['id' => 'Ubah', 'en' => 'Edit'],
        'deactivate' => ['id' => 'Nonaktifkan', 'en' => 'Deactivate'],
        // The list's filters and the two new columns.
        'tabAll' => ['id' => 'Semua', 'en' => 'All'],
        'tabKonfirmed' => ['id' => 'Terkonfirmasi', 'en' => 'Confirmed'],
        'tabPending' => ['id' => 'Menunggu', 'en' => 'Pending'],
        'tabRejected' => ['id' => 'Ditolak', 'en' => 'Rejected'],
        'searchLabel' => ['id' => 'Cari', 'en' => 'Search'],
        'searchPlaceholder' => [
            'id' => 'Cari berdasarkan nama, kategori, vendor, atau deskripsi',
            'en' => 'Search by name, category, vendor, or description',
        ],
        'colImage' => ['id' => 'Gambar', 'en' => 'Image'],
        'colDescription' => ['id' => 'Deskripsi', 'en' => 'Description'],
        'approve' => ['id' => 'Setujui', 'en' => 'Approve'],
        'reject' => ['id' => 'Tolak', 'en' => 'Reject'],
        'rejectNote' => ['id' => 'Catatan penolakan', 'en' => 'Rejection note'],
        'requiresRejectNote' => ['id' => 'Catatan wajib diisi', 'en' => 'A note is required'],
        'noImage' => ['id' => 'Tanpa gambar', 'en' => 'No image'],
        // Short confirmations after a decision (owner decision 2026-11-09).
        'noticeApproved' => ['id' => 'Item disetujui.', 'en' => 'Item approved.'],
        'noticeRejected' => ['id' => 'Item ditolak.', 'en' => 'Item rejected.'],
        'noticeDeactivated' => ['id' => 'Item dinonaktifkan.', 'en' => 'Item deactivated.'],
        // The form.
        'formCreateTitle' => ['id' => 'Tambah Item', 'en' => 'Add item'],
        'formEditTitle' => ['id' => 'Ubah Item', 'en' => 'Edit item'],
        'fieldNama' => ['id' => 'Nama', 'en' => 'Name'],
        'fieldVendor' => ['id' => 'Vendor', 'en' => 'Vendor'],
        'optionNoVendor' => ['id' => '— Milik perusahaan —', 'en' => '— Company-owned —'],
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
        'fieldCategoryHint' => [
            'id' => 'Termasuk kategori yang sudah dinonaktifkan.',
            'en' => 'Includes the retired categories.',
        ],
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
    ];

    /**
     * Every item, filtered by the tab and the search, with its vendor, its
     * category and its photo.
     */
    public function index(Request $request): View
    {
        Gate::authorize('manage-catalog');

        $tab = $this->tab($request);
        $cari = $this->searchTerm($request);

        $items = CatalogItem::query()
            ->with(['vendor', 'category', 'packages', 'media'])
            ->when($tab === 'konfirmed', fn ($query) => $query->where('status', KontenStatus::Disetujui->value))
            ->when($tab === 'pending', fn ($query) => $query->whereIn('status', [
                KontenStatus::Menunggu->value,
                KontenStatus::Draf->value,
            ]))
            ->when($tab === 'rejected', fn ($query) => $query->where('status', KontenStatus::Ditolak->value))
            ->when($cari !== null, function ($query) use ($cari): void {
                $query->where(function ($query) use ($cari): void {
                    $query->where('nama', 'like', "%{$cari}%")
                        ->orWhere('deskripsi', 'like', "%{$cari}%")
                        ->orWhereHas('vendor', fn ($v) => $v->where('nama_vendor', 'like', "%{$cari}%"))
                        ->orWhereHas('category', fn ($c) => $c->where('nama', 'like', "%{$cari}%"));
                });
            })
            ->orderByDesc('id')
            ->get();

        return view('manager.items.index', [
            'copy' => self::COPY,
            'items' => $items,
            'statusTones' => self::STATUS_TONES,
            'locale' => app()->getLocale(),
            'tab' => $tab,
            'cari' => $cari ?? '',
        ]);
    }

    /**
     * The empty form: every category (active or retired) and every vendor.
     */
    public function create(Request $request): View
    {
        Gate::authorize('manage-catalog');

        return view('manager.items.form', $this->formData());
    }

    /**
     * Create the item the request describes.
     *
     * The Manager may name any vendor, or none at all for a company-owned
     * item; the governance is the server's, exactly as the vendor's portal.
     */
    public function store(SaveCatalogItemRequest $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $actor = $this->actor($request);
        $this->validateMedia($request);

        DB::transaction(function () use ($request, $actor): void {
            $item = new CatalogItem;
            $item->fill($request->itemAttributes());

            // The Manager names the supplier, or leaves it null for a
            // company-owned item — the same field the vendor portal forces.
            $item->vendor_id = $request->vendorId();
            $item->category_id = $this->categoryId($request, $actor);
            $item->slug = $this->uniqueSlug($request->input('nama'));

            $item->status = KontenStatus::Disetujui;
            $item->penulis_id = $actor->getKey();
            $item->disetujui_pada = now();
            $item->disetujui_oleh = null;
            $item->save();

            if ($request->hasFile('media')) {
                $item->media_id = CatalogMedia::store($request->file('media'), $actor)->getKey();
                $item->save();
            }

            $this->syncPackages($item, $request);

            AuditLogger::record($actor, 'buat', 'konten', $item->getKey(), null, $this->auditPayload($item));
        });

        return redirect()->route('manager.items.index');
    }

    /**
     * The form that edits any item.
     */
    public function edit(Request $request): View
    {
        Gate::authorize('manage-catalog');
        $item = $this->item($request);

        return view('manager.items.form', $this->formData($item));
    }

    /**
     * Apply the change the request describes — to any item, not just one the
     * Manager wrote.
     */
    public function update(SaveCatalogItemRequest $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $actor = $this->actor($request);
        $item = $this->item($request);
        $this->validateMedia($request);

        DB::transaction(function () use ($request, $actor, $item): void {
            $before = $this->auditPayload($item);

            $item->fill($request->itemAttributes());
            $item->vendor_id = $request->vendorId();
            $item->category_id = $this->categoryId($request, $actor);
            $item->slug = $this->uniqueSlug($request->input('nama'), $item->getKey());
            $item->save();

            if ($request->hasFile('media')) {
                $item->media_id = CatalogMedia::store($request->file('media'), $actor)->getKey();
                $item->save();
            }

            $this->syncPackages($item, $request);

            AuditLogger::record($actor, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return redirect()->route('manager.items.index');
    }

    /**
     * Deactivate any item: the row is soft-deleted, never destroyed.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $actor = $this->actor($request);
        $item = $this->item($request);

        DB::transaction(function () use ($actor, $item): void {
            $before = $this->auditPayload($item);

            $item->delete();

            AuditLogger::record($actor, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return $this->backToItems($request, 'deactivated');
    }

    /**
     * Approve a pending item: the Manager is the highest authority on the
     * catalogue, so the approval writes the status, the approver and the
     * time, and clears any earlier rejection note. The change and its audit
     * row commit together or not at all. A row that is not waiting is a
     * no-op.
     */
    public function approve(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $actor = $this->actor($request);
        $item = $this->item($request);

        if (! $this->isPending($item)) {
            return $this->backToItems($request);
        }

        DB::transaction(function () use ($actor, $item): void {
            $before = $this->auditPayload($item);

            $item->status = KontenStatus::Disetujui;
            $item->disetujui_oleh = $actor->getKey();
            $item->disetujui_pada = now();
            $item->catatan_penolakan = null;
            $item->save();

            AuditLogger::record($actor, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return $this->backToItems($request, 'approved');
    }

    /**
     * Reject a pending item with a required note.
     *
     * The note lives in the row (`catatan_penolakan`) and in the audit row.
     * The reviewer fields are left as-is, exactly as the content flow leaves
     * them. A row that is not waiting is a no-op.
     */
    public function reject(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');
        $actor = $this->actor($request);
        $item = $this->item($request);

        if (! $this->isPending($item)) {
            return $this->backToItems($request);
        }

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:1', 'max:500'],
        ], [
            'catatan.required' => 'Catatan penolakan wajib diisi',
            'catatan.min' => 'Catatan penolakan minimal 1 karakter',
            'catatan.max' => 'Catatan penolakan maksimal 500 karakter',
        ]);

        $reason = trim($validated['catatan']);

        DB::transaction(function () use ($actor, $item, $reason): void {
            $before = $this->auditPayload($item);

            $item->status = KontenStatus::Ditolak;
            $item->catatan_penolakan = $reason;
            $item->save();

            AuditLogger::record($actor, 'ubah', 'konten', $item->getKey(), $before, $this->auditPayload($item));
        });

        return redirect()->route('manager.items.index');
    }

    /**
     * The signed-in Manager, after the gate has passed.
     */
    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }

    /**
     * The item the request names, or 404.
     */
    private function item(Request $request): CatalogItem
    {
        $id = $request->route('item');

        $item = is_numeric($id) ? CatalogItem::query()->find((int) $id) : null;

        abort_if($item === null, 404);

        return $item;
    }

    /**
     * The tab the request asks for: `konfirmed`, `pending`, `rejected` or
     * `all`. An unknown or missing value is `all` — the listing widens
     * instead of failing, so a crafted URL never breaks the screen.
     */
    private function tab(Request $request): string
    {
        $key = (string) $request->query('tab', '');

        return match ($key) {
            'konfirmed' => 'konfirmed',
            'pending' => 'pending',
            'rejected' => 'rejected',
            default => 'all',
        };
    }

    /**
     * The search term the request carries, or null when there is none.
     */
    private function searchTerm(Request $request): ?string
    {
        $cari = $request->query('cari');

        if (! is_string($cari) || trim($cari) === '') {
            return null;
        }

        return trim($cari);
    }

    /**
     * Whether the item is waiting for a decision — the only rows the
     * approve and reject actions may move.
     */
    private function isPending(CatalogItem $item): bool
    {
        return in_array($item->status, [KontenStatus::Menunggu, KontenStatus::Draf], true);
    }

    /**
     * Return to the item list keeping the active tab and search, with a short
     * notice of what just changed.
     *
     * The action forms carry the current `tab` and `cari` as hidden inputs,
     * so a manager triaging the Pending tab stays on it.
     */
    private function backToItems(Request $request, ?string $result = null): RedirectResponse
    {
        $redirect = redirect()->route('manager.items.index', array_filter([
            'tab' => $request->input('tab'),
            'cari' => $request->input('cari'),
        ]));

        return $result === null ? $redirect : $redirect->with('notice', self::COPY['notice'.ucfirst($result)]);
    }

    /**
     * Validate the optional photo, when the request carries one.
     */
    private function validateMedia(Request $request): void
    {
        if (! $request->hasFile('media')) {
            return;
        }

        $request->validate([
            'media' => ['image', 'mimes:jpg,jpeg,webp', 'max:5120'],
        ], [
            'media.image' => 'Berkas harus berupa gambar',
            'media.mimes' => 'Format gambar harus JPG atau WebP (PNG tidak didukung).',
            'media.max' => 'Ukuran gambar maksimal 5 MB',
        ]);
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
        $category->created_by_id = $actor->getKey();
        $category->save();

        return $category->getKey();
    }

    /**
     * Replace the item's packages with the repeater's rows.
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
     * A slug from the name, unique across the table — including soft-deleted
     * rows, whose slug the unique index still holds.
     */
    private function uniqueSlug(?string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug((string) $name) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (CatalogItem::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * A slug from the category name, uniquified when the base is taken.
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
            'catatan_penolakan' => $item->catatan_penolakan,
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
            // Active first, then retired: the Manager files under either.
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        if ($item?->category_id !== null && ! $categories->contains('id', $item->category_id)) {
            $categories->push($item->category);
        }

        return [
            'copy' => self::COPY,
            'locale' => app()->getLocale(),
            'item' => $item,
            'categories' => $categories,
            'vendors' => Vendor::query()->orderBy('nama_vendor')->get(),
            'action' => $item === null
                ? route('manager.items.create')
                : route('manager.items.update', $item->getKey()),
            'cancelRoute' => route('manager.items.index'),
        ];
    }
}
