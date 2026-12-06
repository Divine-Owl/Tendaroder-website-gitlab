<?php

namespace App\Http\Requests\Catalog;

use App\Enums\CatalogAvailability;
use App\Enums\CatalogItemType;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The catalogue-item form's payload, shared by the vendor portal and the
 * Manager area (owner decision 2026-11-09).
 *
 * One request, two actors: a vendor files the items it supplies from its own
 * portal, the Manager files and reassigns any item. The fields are the row's
 * own — name, description, capacity, the two pricing shapes and the
 * availability — plus the category picker (an existing tab or a new name) and
 * the package repeater.
 *
 * Two facts are deliberately **not** fields, so a crafted payload can never
 * set them:
 *  - `status`, `penulis_id`, `disetujui_pada` and `disetujui_oleh` are the
 *    governance columns the controller writes (a vendor's item goes live at
 *    once, reviewed later).
 *  - the vendor area's `vendor_id` is forced server-side from the signed-in
 *    vendor's record; the field is only read by the Manager area, where it
 *    names the supplier (or null for a company-owned item).
 */
class SaveCatalogItemRequest extends FormRequest
{
    /**
     * The bilingual copy of every failure, keyed by the stable rule key.
     *
     * The Indonesian half is what the validator shows; the English half is
     * the companion the screens may render beside it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'nama.required' => ['id' => 'Nama item wajib diisi', 'en' => 'The item name is required'],
        'nama.string' => ['id' => 'Nama item tidak valid', 'en' => 'The item name is not valid'],
        'nama.max' => ['id' => 'Nama item maksimal 255 karakter', 'en' => 'The item name may be at most 255 characters'],
        'deskripsi.string' => ['id' => 'Deskripsi tidak valid', 'en' => 'The description is not valid'],
        'deskripsi.max' => ['id' => 'Deskripsi maksimal 2000 karakter', 'en' => 'The description may be at most 2000 characters'],
        'kapasitas.string' => ['id' => 'Kapasitas tidak valid', 'en' => 'The capacity is not valid'],
        'kapasitas.max' => ['id' => 'Kapasitas maksimal 255 karakter', 'en' => 'The capacity may be at most 255 characters'],
        'jenis.required' => ['id' => 'Jenis item wajib diisi', 'en' => 'The item type is required'],
        'jenis.enum' => ['id' => 'Jenis item tidak valid', 'en' => 'The item type is not valid'],
        'harga.required' => ['id' => 'Harga wajib diisi untuk item satuan', 'en' => 'A price is required for a single item'],
        'harga.integer' => ['id' => 'Harga harus berupa angka bulat', 'en' => 'The price must be a whole number'],
        'harga.min' => ['id' => 'Harga tidak boleh negatif', 'en' => 'The price may not be negative'],
        'ketersediaan.required' => ['id' => 'Ketersediaan wajib diisi', 'en' => 'The availability is required'],
        'ketersediaan.enum' => ['id' => 'Ketersediaan tidak valid', 'en' => 'The availability is not valid'],
        'category_id.integer' => ['id' => 'Kategori tidak valid', 'en' => 'The category is not valid'],
        'category_id.exists' => ['id' => 'Kategori tidak ditemukan', 'en' => 'The category was not found'],
        'new_category.string' => ['id' => 'Nama kategori baru tidak valid', 'en' => 'The new category name is not valid'],
        'new_category.max' => ['id' => 'Nama kategori baru maksimal 255 karakter', 'en' => 'The new category name may be at most 255 characters'],
        'gambar.image' => ['id' => 'Berkas harus berupa gambar', 'en' => 'The file must be an image'],
        'gambar.mimes' => ['id' => 'Gambar harus berformat JPEG, PNG, atau WebP', 'en' => 'The image must be a JPEG, PNG or WebP'],
        'gambar.max' => ['id' => 'Gambar maksimal 5 MB', 'en' => 'The image may be at most 5 MB'],
        'vendor_id.integer' => ['id' => 'Vendor tidak valid', 'en' => 'The vendor is not valid'],
        'vendor_id.exists' => ['id' => 'Vendor tidak ditemukan', 'en' => 'The vendor was not found'],
        'packages.array' => ['id' => 'Daftar paket tidak valid', 'en' => 'The package list is not valid'],
        'packages.required' => ['id' => 'Item paket wajib punya minimal satu baris paket', 'en' => 'A package item needs at least one package row'],
        'packages.min' => ['id' => 'Item paket wajib punya minimal satu baris paket', 'en' => 'A package item needs at least one package row'],
        'packages.*.tier.required' => ['id' => 'Ukuran paket wajib diisi', 'en' => 'The package size is required'],
        'packages.*.tier.string' => ['id' => 'Ukuran paket tidak valid', 'en' => 'The package size is not valid'],
        'packages.*.tier.max' => ['id' => 'Ukuran paket maksimal 255 karakter', 'en' => 'The package size may be at most 255 characters'],
        'packages.*.tier.distinct' => ['id' => 'Ukuran paket tidak boleh kembar', 'en' => 'The package sizes must be distinct'],
        'packages.*.harga.required' => ['id' => 'Harga paket wajib diisi', 'en' => 'The package price is required'],
        'packages.*.harga.integer' => ['id' => 'Harga paket harus berupa angka bulat', 'en' => 'The package price must be a whole number'],
        'packages.*.harga.min' => ['id' => 'Harga paket tidak boleh negatif', 'en' => 'The package price may not be negative'],
    ];

    /**
     * Authorise before the rules run.
     *
     * The Manager area's gate is called here, ahead of validation, so an
     * account outside the Manager role gets a 403 rather than a validation
     * error it could use to probe the form. The vendor area's guard is the
     * same two facts the controller re-checks — the vendor role and a vendor
     * record behind it.
     */
    public function authorize(): bool
    {
        $name = (string) $this->route()?->getName();

        if (str_starts_with($name, 'manager.')) {
            Gate::authorize('manage-catalog');

            return true;
        }

        if (str_starts_with($name, 'vendor.')) {
            $account = $this->user();

            abort_unless(
                $account instanceof User
                    && $account->role() === Role::Vendor
                    && $account->vendor_id !== null,
                403,
            );
        }

        return true;
    }

    /**
     * The rules the item's payload must satisfy.
     *
     * `harga` is required only for a single item, and ignored (stored null)
     * for a package item; the package repeater is required only for a package
     * item.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $jenis = (string) $this->input('jenis');

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kapasitas' => ['nullable', 'string', 'max:255'],
            'jenis' => ['required', Rule::enum(CatalogItemType::class)],
            'harga' => [
                Rule::requiredIf($jenis === CatalogItemType::Satuan->value),
                'nullable', 'integer', 'min:0',
            ],
            'ketersediaan' => ['required', Rule::enum(CatalogAvailability::class)],
            // A retired category is a valid filing for the Manager, so the
            // rule asks only that the row exists.
            'category_id' => ['nullable', 'integer', 'exists:catalog_categories,id'],
            'new_category' => ['nullable', 'string', 'max:255'],
            // The item's single photo — optional, and an image within a sane
            // size. The file itself is stored by `CatalogMedia`; the rule
            // only admits a plain image type.
            'gambar' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            // Only the Manager area reads this: the vendor portal forces the
            // supplier from the signed-in vendor's record.
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
        ];

        if ($jenis === CatalogItemType::Paket->value) {
            // A package item prices through its rows: at least one, and the
            // sizes must be distinct so the item's unique tier index is
            // never the thing that fails.
            $rules['packages'] = ['required', 'array', 'min:1'];
            $rules['packages.*.tier'] = ['required', 'string', 'max:255', 'distinct'];
            $rules['packages.*.harga'] = ['required', 'integer', 'min:0'];
        } else {
            // A single item carries no package: whatever the repeater sent
            // (the hidden half of the form is still submitted) is ignored,
            // so the rows are never validated.
            $rules['packages'] = ['nullable', 'array'];
        }

        return $rules;
    }

    /**
     * The Indonesian half of the bilingual copy.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (self::COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The item's own fillable facts, as the model casts them.
     *
     * `harga` is null for a package item: its money lives in the packages.
     * This method never returns `vendor_id`, `category_id`, `slug` or any
     * governance column — those are the controller's.
     *
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        $jenis = $this->enum('jenis', CatalogItemType::class);
        $deskripsi = $this->input('deskripsi');
        $kapasitas = $this->input('kapasitas');

        return [
            'nama' => trim((string) $this->input('nama')),
            'deskripsi' => is_string($deskripsi) && trim($deskripsi) !== '' ? trim($deskripsi) : null,
            'kapasitas' => is_string($kapasitas) && trim($kapasitas) !== '' ? trim($kapasitas) : null,
            'jenis' => $jenis,
            'harga' => $jenis === CatalogItemType::Satuan ? (int) $this->input('harga') : null,
            'ketersediaan' => $this->enum('ketersediaan', CatalogAvailability::class),
        ];
    }

    /**
     * The new category name, or null when the field is empty.
     */
    public function newCategoryName(): ?string
    {
        $name = trim((string) $this->input('new_category', ''));

        return $name === '' ? null : $name;
    }

    /**
     * The chosen existing category, or null for an unfiled item.
     */
    public function categoryId(): ?int
    {
        $id = $this->input('category_id');

        return $id === null || $id === '' ? null : (int) $id;
    }

    /**
     * The chosen vendor, or null for a company-owned item (Manager area).
     */
    public function vendorId(): ?int
    {
        $id = $this->input('vendor_id');

        return $id === null || $id === '' ? null : (int) $id;
    }

    /**
     * The package rows the repeater sent, blanks removed.
     *
     * @return list<array{tier: string, harga: int}>
     */
    public function packageRows(): array
    {
        $rows = [];

        foreach ((array) $this->input('packages', []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $tier = trim((string) ($row['tier'] ?? ''));

            if ($tier === '') {
                continue;
            }

            $rows[] = ['tier' => $tier, 'harga' => (int) ($row['harga'] ?? 0)];
        }

        return $rows;
    }
}
