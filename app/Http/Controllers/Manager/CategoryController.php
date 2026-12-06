<?php

namespace App\Http\Controllers\Manager;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\CatalogCategory;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Manager — the catalogue's categories (owner decision 2026-11-09).
 *
 * The categories are the tabs the public catalogue navigates by, so the
 * Manager owns the list: the screens create, rename and retire them. A
 * category is **deactivated**, never deleted — deleting one would leave the
 * items filed under it unfiled, and the audit log is the register of what
 * happened, not a cascade.
 *
 * Every screen and every submit authorises with `manage-catalog` on the
 * server: a hidden button is never the authority. The gate checks the role,
 * so a Staff or Client account gets 403 on the GETs and the POSTs alike.
 *
 * The slug is the category's public address. It is derived from the name
 * server-side on creation — never accepted from the payload — and made unique
 * by appending a numeric suffix when it is taken. A rename never re-derives
 * it: the URL is a public address, so moving it would break every link and
 * bookmark that points at the tab.
 */
class CategoryController extends Controller
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a reworded
     * Indonesian message never drops the English line. It is the Staff
     * account request's mechanism, inlined here rather than a FormRequest.
     */
    private const FAILURE_KEYS = 'category_failure_keys';

    /**
     * The screens' bilingual copy: one map, one key per unit, read through
     * tval() so no Indonesian literal renders on the English locale.
     *
     * The keys that carry a dot are the validator's rule messages (the
     * Indonesian line is the one the validator shows, the English line the
     * companion rendered beneath it); the plain keys are the screen's own
     * copy.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The list.
        'indexTitle' => ['id' => 'Kelola Kategori', 'en' => 'Manage categories'],
        'indexHeading' => ['id' => 'Kelola Kategori', 'en' => 'Manage categories'],
        'indexSubline' => [
            'id' => 'Kategori adalah tab navigasi katalog publik.',
            'en' => 'The categories are the tabs the public catalogue navigates by.',
        ],
        'skip' => ['id' => 'Lewati ke konten', 'en' => 'Skip to content'],
        'add' => ['id' => 'Tambah Kategori', 'en' => 'Add a category'],
        'empty' => ['id' => 'Belum ada kategori.', 'en' => 'No categories yet.'],
        'listLabel' => ['id' => 'Daftar kategori', 'en' => 'Category list'],
        'colOrder' => ['id' => 'Urutan', 'en' => 'Order'],
        'colName' => ['id' => 'Nama', 'en' => 'Name'],
        'colSlug' => ['id' => 'Slug', 'en' => 'Slug'],
        'colItems' => ['id' => 'Item', 'en' => 'Items'],
        'colStatus' => ['id' => 'Status', 'en' => 'Status'],
        'colAction' => ['id' => 'Aksi', 'en' => 'Action'],
        'stateActive' => ['id' => 'Aktif', 'en' => 'Active'],
        'stateInactive' => ['id' => 'Nonaktif', 'en' => 'Inactive'],
        'edit' => ['id' => 'Ubah', 'en' => 'Edit'],
        'deactivate' => ['id' => 'Nonaktifkan', 'en' => 'Deactivate'],
        'alreadyInactive' => ['id' => 'Sudah nonaktif', 'en' => 'Already inactive'],

        // The form.
        'createTitle' => ['id' => 'Tambah Kategori', 'en' => 'Add a category'],
        'createHeading' => ['id' => 'Tambah Kategori', 'en' => 'Add a category'],
        'editTitle' => ['id' => 'Ubah Kategori', 'en' => 'Edit category'],
        'editHeading' => ['id' => 'Ubah Kategori', 'en' => 'Edit category'],
        'back' => ['id' => 'Kembali ke daftar kategori', 'en' => 'Back to the category list'],
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'fieldName' => ['id' => 'Nama', 'en' => 'Name'],
        'fieldNameEn' => ['id' => 'Nama (Inggris)', 'en' => 'Name (English)'],
        'fieldOrder' => ['id' => 'Urutan', 'en' => 'Order'],
        'optional' => ['id' => 'opsional', 'en' => 'optional'],
        'orderHint' => [
            'id' => 'Angka kecil tampil lebih dahulu. Bawaan 0.',
            'en' => 'A lower number appears first. Default 0.',
        ],
        'slugNote' => [
            'id' => 'Alamat kategori ini adalah URL publik dan tidak berubah saat nama diubah.',
            'en' => "This category's address is a public URL and does not change when the name is edited.",
        ],

        // The validator's copy, Indonesian first.
        'nama.required' => ['id' => 'Nama wajib diisi', 'en' => 'The name is required'],
        'nama.string' => ['id' => 'Nama tidak valid', 'en' => 'The name is not valid'],
        'nama.max' => ['id' => 'Nama maksimal 255 karakter', 'en' => 'The name may be at most 255 characters'],
        'nama_en.string' => ['id' => 'Nama Inggris tidak valid', 'en' => 'The English name is not valid'],
        'nama_en.max' => ['id' => 'Nama Inggris maksimal 255 karakter', 'en' => 'The English name may be at most 255 characters'],
        'urutan.integer' => ['id' => 'Urutan harus berupa angka', 'en' => 'The order must be a number'],
        'urutan.min' => ['id' => 'Urutan minimal 0', 'en' => 'The order must be at least 0'],
        'urutan.max' => ['id' => 'Urutan maksimal 65535', 'en' => 'The order may be at most 65535'],
    ];

    /**
     * The category list.
     *
     * Every category is listed — active and retired alike — in the editorial
     * order (`urutan`, then `nama`), and each row carries the number of items
     * filed under it. The count is read in one query, so the screen never
     * issues a query per row.
     */
    public function index(): View
    {
        Gate::authorize('manage-catalog');

        $categories = CatalogCategory::query()
            ->withCount('items')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view('manager.categories.index', [
            'categories' => $categories,
            'copy' => self::COPY,
        ]);
    }

    /**
     * Show the category-creation form.
     */
    public function create(): View
    {
        Gate::authorize('manage-catalog');

        return view('manager.categories.form', [
            'category' => new CatalogCategory,
            'copy' => self::COPY,
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered.
            'english' => self::englishMessages(session(self::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Create the category the request describes.
     *
     * The slug and the creator are forced server-side: the payload carries a
     * name, an optional English name and an order, and nothing else. The row
     * and the audit row that records its creation commit together or not at
     * all — a category whose creation was never audited is exactly what the
     * audit log exists to prevent.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $data = $this->payload($request, 'manager.categories.create');
        $actor = Auth::user();

        $this->createCategory($actor, $data);

        // The house redirects silently: the updated register is the
        // confirmation.
        return redirect()->route('manager.categories.index');
    }

    /**
     * Show the category-edit form.
     */
    public function edit(CatalogCategory $category): View
    {
        Gate::authorize('manage-catalog');

        return view('manager.categories.form', [
            'category' => $category,
            'copy' => self::COPY,
            'english' => self::englishMessages(session(self::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The slug is deliberately not re-derived. It is the category's public
     * address — the catalogue's URLs are built from it — so a rename must not
     * move the page out from under every link and bookmark. The change and
     * its audit row commit together or not at all.
     */
    public function update(Request $request, CatalogCategory $category): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $data = $this->payload($request, 'manager.categories.edit', ['category' => $category]);
        $actor = Auth::user();

        DB::transaction(function () use ($actor, $category, $data): void {
            $before = $this->facts($category);

            $category->nama = $data['nama'];
            $category->nama_en = $data['nama_en'];
            $category->urutan = $data['urutan'];
            // `slug` is left untouched on purpose: see the method's docblock.
            $category->save();

            $after = $this->facts($category);

            // Nothing changed: there is no write to record.
            if ($before === $after) {
                return;
            }

            AuditLogger::record($actor, 'ubah', 'konten', $category->getKey(), $before, $after);
        });

        return redirect()->route('manager.categories.index');
    }

    /**
     * Deactivate a category.
     *
     * The row is deactivated, never destroyed: deleting it would leave the
     * items filed under it unfiled, and the audit log is the register of what
     * happened. The change and its audit row commit together or not at all.
     */
    public function destroy(CatalogCategory $category): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        // Already retired: there is no change to record, so the request is
        // answered with a silent redirect and no audit row — the staff
        // revoke's precedent.
        if (! $category->aktif) {
            return redirect()->route('manager.categories.index');
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $category): void {
            $before = $this->facts($category);

            $category->aktif = false;
            $category->save();

            AuditLogger::record($actor, 'ubah', 'konten', $category->getKey(), $before, $this->facts($category));
        });

        return redirect()->route('manager.categories.index');
    }

    /**
     * Write the category the payload describes and its creation audit row.
     *
     * The two commit together. Two simultaneous creations that derive the
     * same slug both pass the uniquifier's read; only the unique index can
     * stop the second, so its violation is answered by deriving the next free
     * suffix and trying again — three times, then the failure surfaces rather
     * than looping.
     *
     * @param  array{nama: string, nama_en: ?string, urutan: int}  $data
     */
    private function createCategory(User $actor, array $data): CatalogCategory
    {
        $attempts = 0;

        while (true) {
            try {
                return DB::transaction(function () use ($actor, $data): CatalogCategory {
                    $category = new CatalogCategory;
                    $category->nama = $data['nama'];
                    $category->nama_en = $data['nama_en'];
                    // The slug is derived from the name server-side and made
                    // unique here; it is never taken from the payload.
                    $category->slug = $this->uniqueSlug(Str::slug($data['nama']));
                    $category->urutan = $data['urutan'];
                    $category->aktif = true;
                    // The manager who opened it. Not fillable on the model, so
                    // it is set explicitly and saved with the row.
                    $category->created_by_id = $actor->getKey();
                    $category->save();

                    AuditLogger::record($actor, 'buat', 'konten', $category->getKey(), null, $this->facts($category));

                    return $category;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if (++$attempts >= 3) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * Validate the payload and hand back the three fields the screens carry.
     *
     * A crafted `slug` is simply ignored: it is not in the rules and is never
     * read, so the derived slug always wins. A failure lands on the form the
     * request came from, with the English companions remembered.
     *
     * @param  array<string, mixed>  $parameters
     * @return array{nama: string, nama_en: ?string, urutan: int}
     */
    private function payload(Request $request, string $route, array $parameters = []): array
    {
        $validator = Validator::make($request->all(), [
            // The columns are `varchar(255)`: an over-length value is refused
            // here, never at the database as a 500.
            'nama' => ['required', 'string', 'max:255'],
            'nama_en' => ['nullable', 'string', 'max:255'],
            // `urutan` is an unsigned small integer; the default is 0.
            'urutan' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ], $this->messages());

        if ($validator->fails()) {
            $request->session()->flash(self::FAILURE_KEYS, $this->failureKeys($validator));

            throw (new ValidationException($validator))->redirectTo(route($route, $parameters));
        }

        $validated = $validator->validated();

        return [
            'nama' => trim((string) $validated['nama']),
            'nama_en' => $this->nullableString($validated['nama_en'] ?? null),
            'urutan' => (int) ($validated['urutan'] ?? 0),
        ];
    }

    /**
     * The Indonesian half of the bilingual copy, keyed by the rule key.
     *
     * Only the rule messages (the keys that carry a dot) are handed to the
     * validator; the screen's own copy is read through tval() in the views.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        $messages = [];

        foreach (self::COPY as $key => $copy) {
            if (str_contains($key, '.')) {
                $messages[$key] = $copy['id'];
            }
        }

        return $messages;
    }

    /**
     * The stable keys of the rules that failed, keyed by field.
     *
     * @return array<string, list<string>>
     */
    private function failureKeys(ValidatorContract $validator): array
    {
        $keys = [];

        foreach ($validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $keys[$field][] = $field.'.'.Str::snake(class_basename($rule));
            }
        }

        return $keys;
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    private static function englishMessages(array $failureKeys): array
    {
        $english = [];

        foreach ($failureKeys as $field => $keys) {
            foreach ($keys as $key) {
                if (isset(self::COPY[$key]['en'])) {
                    $english[$field][] = self::COPY[$key]['en'];
                }
            }
        }

        return $english;
    }

    /**
     * A free slug with the given stem: the stem itself, or the stem with the
     * first free numeric suffix (`-2`, `-3`, …).
     *
     * The empty stem `Str::slug` returns for a name of only symbols is
     * replaced by `kategori`, so the column (not-null, unique) always gets a
     * real value.
     */
    private function uniqueSlug(string $base): string
    {
        $stem = $base !== '' ? $base : 'kategori';

        $slug = $stem;
        $suffix = 2;

        while (CatalogCategory::query()->where('slug', $slug)->exists()) {
            $slug = $stem.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * The category's own facts — the payload every audit row carries.
     *
     * @return array{nama: string, nama_en: ?string, slug: string, urutan: int, aktif: bool}
     */
    private function facts(CatalogCategory $category): array
    {
        return [
            'nama' => $category->nama,
            'nama_en' => $category->nama_en,
            'slug' => $category->slug,
            'urutan' => $category->urutan,
            'aktif' => $category->aktif,
        ];
    }

    /**
     * An optional text field: a missing or empty value is null.
     */
    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
