<?php

namespace App\Content;

use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Models\CatalogItem;
use App\Models\GalleryAlbum;
use App\Models\KontenSitus;
use App\Models\Promotion;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The source of the public content types and the two placeholders.
 *
 * The array key is `jenis_konten`: the value the audit rows write and the type
 * filter reads. `slug` is the route segment the type is addressed at
 * (`/catalogue`); `model` the table the row lives on; `label` the word the
 * interface shows. `stakeholder` and `permit` are placeholders -- no table, no
 * row, no form: the workspace renders the labelled band for them instead of a
 * form (A5 recorded in the plan).
 *
 * The map's `fields` describe the inputs the row carries and the rules the
 * controller validates them against; `listColumn`/`summaryColumn` describe how
 * the list reads the row. Status, the approver and the approval time are the
 * proposal flow's (the list and the queue read the standard `status` column);
 * they are written by the server, never by the payload.
 *
 * @see App\Enums\Module Content is the module the two screens guard.
 */
final class ContentType
{
    /**
     * The columns of the proposal flow: `status`, `disetujui_oleh` and
     * `disetujui_pada`.
     *
     * A request payload may never write them -- a crafted payload may not
     * publish itself, so the workspace rejects any of the three wherever it
     * appears (the governed models refuse them, and the others overwrite the
     * payload's own value).
     *
     * @var list<string>
     */
    public const GOVERNED_COLUMNS = ['status', 'disetujui_oleh', 'disetujui_pada'];

    /**
     * The `in:` list of the catalogue availability values, for the rules the
     * map carries.
     *
     * @var string
     */
    private const AVAILABILITY_VALUES = 'Tersedia,Terbatas,Habis';

    /**
     * The `in:` list of the event-type values, for the rules the map carries.
     *
     * @var string
     */
    private const JENIS_ACARA_VALUES = 'event,bazaar,pentas_seni,majelis_talim,anniversary_bikers,rapat_perusahaan,tasyakuran_rumah,pesta_ulang_tahun,pernikahan_lamaran,peresmian_perusahaan,acara_musik_konser,kompetisi_perlombaan,tenda_duka_pemakaman,khitanan_sunatan,acara_keagamaan,acara_kenegaraan_pemilu,lainnya';

    /**
     * The `in:` list of the article-type values, for the rules the map
     * carries.
     *
     * @var string
     */
    private const JENIS_ARTIKEL_VALUES = 'studi_kasus,panduan,promo';

    /**
     * The eight types: the six that carry a row and the two placeholders.
     *
     * @var array<string, array{
     *     slug: string,
     *     model: class-string<Model>|null,
     *     label: array{id: string, en: string},
     *     listColumn?: string,
     *     summaryColumn?: string,
     *     fields?: array<string, array{
     *         label: array{id: string, en: string},
     *         input: string,
     *         options?: string,
     *         required?: bool,
     *         rules: array<int|string>
     *     }>,
     *     placeholder: bool,
     * }>
     */
    public const MAP = [
        // The catalogue item -- the rentable thing with its three tiers.
        'catalog' => [
            'slug' => 'catalogue',
            'model' => CatalogItem::class,
            'label' => ['id' => 'Katalog', 'en' => 'Catalogue'],
            'listColumn' => 'nama',
            'summaryColumn' => 'deskripsi',
            'placeholder' => false,
            'list' => "id, 'catalog' as jenis_konten, nama as judul, deskripsi as ringkasan, status, penulis_id, updated_at",
            'audit' => ['jenis_konten', 'nama', 'slug', 'deskripsi', 'kapasitas', 'ketersediaan', 'media_id', 'urutan', 'ringkasan', 'status', 'penulis_id'],
            'fields' => [
                'nama' => ['label' => ['id' => 'Nama', 'en' => 'Name'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'slug' => ['label' => ['id' => 'Slug', 'en' => 'Slug'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'alpha_dash', 'max:255']],
                'deskripsi' => ['label' => ['id' => 'Deskripsi', 'en' => 'Description'], 'input' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                'kapasitas' => ['label' => ['id' => 'Kapasitas', 'en' => 'Capacity'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                'ketersediaan' => ['label' => ['id' => 'Ketersediaan', 'en' => 'Availability'], 'input' => 'select', 'options' => self::AVAILABILITY_VALUES, 'required' => true, 'rules' => ['required', 'string', 'in:'.self::AVAILABILITY_VALUES]],
                'media_id' => ['label' => ['id' => 'Foto', 'en' => 'Photo'], 'input' => 'select', 'options' => 'media', 'rules' => ['nullable', 'exists:media,id']],
                'urutan' => ['label' => ['id' => 'Urutan', 'en' => 'Order'], 'input' => 'integer', 'rules' => ['nullable', 'integer', 'min:0']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan perubahan', 'en' => 'Change summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
            ],
        ],

        // The promotion and the period it runs in.
        'promotion' => [
            'slug' => 'promotion',
            'model' => Promotion::class,
            'label' => ['id' => 'Promo', 'en' => 'Promo'],
            'listColumn' => 'judul',
            'summaryColumn' => 'keterangan',
            'placeholder' => false,
            'list' => "id, 'promotion' as jenis_konten, judul as judul, keterangan as ringkasan, status, penulis_id, updated_at",
            'fields' => [
                'judul' => ['label' => ['id' => 'Judul', 'en' => 'Title'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'potongan' => ['label' => ['id' => 'Potongan', 'en' => 'Discount'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:50']],
                'keterangan' => ['label' => ['id' => 'Keterangan', 'en' => 'Note'], 'input' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                'mulai' => ['label' => ['id' => 'Mulai', 'en' => 'From'], 'input' => 'date', 'required' => true, 'rules' => ['required', 'date']],
                'selesai' => ['label' => ['id' => 'Selesai', 'en' => 'To'], 'input' => 'date', 'required' => true, 'rules' => ['required', 'date', 'after_or_equal:mulai']],
                'urutan' => ['label' => ['id' => 'Urutan', 'en' => 'Order'], 'input' => 'integer', 'rules' => ['nullable', 'integer', 'min:0']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan perubahan', 'en' => 'Change summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
            ],
            'audit' => ['jenis_konten', 'judul', 'potongan', 'keterangan', 'mulai', 'selesai', 'urutan', 'ringkasan', 'status', 'penulis_id'],
        ],

        // The quote and the person who said it, in its context.
        'testimonial' => [
            'slug' => 'testimonial',
            'model' => Testimonial::class,
            'label' => ['id' => 'Testimoni', 'en' => 'Testimonial'],
            'listColumn' => 'pemberi',
            'summaryColumn' => 'kutipan',
            'placeholder' => false,
            'list' => "id, 'testimonial' as jenis_konten, pemberi as judul, kutipan as ringkasan, status, penulis_id, updated_at",
            'fields' => [
                'kutipan' => ['label' => ['id' => 'Kutipan', 'en' => 'Quote'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
                'pemberi' => ['label' => ['id' => 'Pemberi', 'en' => 'Who'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'konteks' => ['label' => ['id' => 'Konteks', 'en' => 'Context'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                'urutan' => ['label' => ['id' => 'Urutan', 'en' => 'Order'], 'input' => 'integer', 'rules' => ['nullable', 'integer', 'min:0']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan perubahan', 'en' => 'Change summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
            ],
            'audit' => ['jenis_konten', 'kutipan', 'pemberi', 'konteks', 'urutan', 'ringkasan', 'status', 'penulis_id'],
        ],

        // The album: recorded (an event the system holds) or stand-alone.
        'gallery' => [
            'slug' => 'gallery',
            'model' => GalleryAlbum::class,
            'label' => ['id' => 'Galeri', 'en' => 'Gallery'],
            'listColumn' => 'nama_acara',
            'summaryColumn' => 'keterangan',
            'placeholder' => false,
            'list' => "id, 'gallery' as jenis_konten, nama_acara as judul, keterangan as ringkasan, status, penulis_id, updated_at",
            'fields' => [
                'nama_acara' => ['label' => ['id' => 'Nama acara', 'en' => 'Event name'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'jenis_acara' => ['label' => ['id' => 'Jenis acara', 'en' => 'Event type'], 'input' => 'select', 'options' => self::JENIS_ACARA_VALUES, 'required' => true, 'rules' => ['required', 'string', 'in:'.self::JENIS_ACARA_VALUES]],
                'tanggal_acara' => ['label' => ['id' => 'Tanggal acara', 'en' => 'Event date'], 'input' => 'date', 'required' => true, 'rules' => ['required', 'date']],
                'lokasi' => ['label' => ['id' => 'Lokasi', 'en' => 'Location'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'keterangan' => ['label' => ['id' => 'Keterangan', 'en' => 'Note'], 'input' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                'urutan' => ['label' => ['id' => 'Urutan', 'en' => 'Order'], 'input' => 'integer', 'rules' => ['nullable', 'integer', 'min:0']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan perubahan', 'en' => 'Change summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
            ],
            'audit' => ['jenis_konten', 'nama_acara', 'jenis_acara', 'tanggal_acara', 'lokasi', 'keterangan', 'urutan', 'ringkasan', 'status', 'penulis_id'],
        ],

        // The service-area page.
        'area' => [
            'slug' => 'area',
            'model' => KontenSitus::class,
            'label' => ['id' => 'Area Layanan', 'en' => 'Service Area'],
            'listColumn' => 'judul',
            'summaryColumn' => 'ringkasan',
            'jenis' => KontenJenis::Area->value,
            'placeholder' => false,
            'fields' => [
                'slug' => ['label' => ['id' => 'Slug', 'en' => 'Slug'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'alpha_dash', 'max:255', 'unique:konten_situs,slug']],
                'judul' => ['label' => ['id' => 'Judul', 'en' => 'Title'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan', 'en' => 'Summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
                'isi' => ['label' => ['id' => 'Isi', 'en' => 'Body'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:100000']],
                'media_id' => ['label' => ['id' => 'Foto', 'en' => 'Photo'], 'input' => 'select', 'options' => 'media', 'rules' => ['nullable', 'exists:media,id']],
                'event_id' => ['label' => ['id' => 'Event terkait', 'en' => 'Linked event'], 'input' => 'select', 'options' => 'event', 'rules' => ['nullable', 'exists:events,id']],
                'parent_id' => ['label' => ['id' => 'Halaman induk', 'en' => 'Parent page'], 'input' => 'select', 'options' => 'konten_situs', 'rules' => ['nullable', 'exists:konten_situs,id']],
                'meta_title' => ['label' => ['id' => 'Meta title', 'en' => 'Meta title'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                'meta_description' => ['label' => ['id' => 'Meta description', 'en' => 'Meta description'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:320']],
            ],
            'list' => "id, 'area' as jenis_konten, judul as judul, ringkasan as ringkasan, status, penulis_id, updated_at",
            'audit' => ['jenis_konten', 'slug', 'judul', 'ringkasan', 'isi', 'media_id', 'event_id', 'parent_id', 'status', 'penulis_id'],
        ],

        // The blog article. It is an area page with an article type inside it.
        'article' => [
            'slug' => 'article',
            'model' => KontenSitus::class,
            'label' => ['id' => 'Artikel Blog', 'en' => 'Blog Article'],
            'listColumn' => 'judul',
            'summaryColumn' => 'ringkasan',
            'jenis' => KontenJenis::Artikel->value,
            'placeholder' => false,
            'fields' => [
                'slug' => ['label' => ['id' => 'Slug', 'en' => 'Slug'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'alpha_dash', 'max:255', 'unique:konten_situs,slug']],
                'judul' => ['label' => ['id' => 'Judul', 'en' => 'Title'], 'input' => 'text', 'required' => true, 'rules' => ['required', 'string', 'max:255']],
                'ringkasan' => ['label' => ['id' => 'Ringkasan', 'en' => 'Summary'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:1000']],
                'isi' => ['label' => ['id' => 'Isi', 'en' => 'Body'], 'input' => 'textarea', 'required' => true, 'rules' => ['required', 'string', 'max:100000']],
                'jenis_artikel' => ['label' => ['id' => 'Jenis artikel', 'en' => 'Article type'], 'input' => 'select', 'options' => self::JENIS_ARTIKEL_VALUES, 'required' => true, 'rules' => ['required', 'string', 'in:'.self::JENIS_ARTIKEL_VALUES]],
                'event_id' => ['label' => ['id' => 'Event terkait', 'en' => 'Linked event'], 'input' => 'select', 'options' => 'event', 'rules' => ['nullable', 'exists:events,id']],
                'media_id' => ['label' => ['id' => 'Foto', 'en' => 'Photo'], 'input' => 'select', 'options' => 'media', 'rules' => ['nullable', 'exists:media,id']],
                'meta_title' => ['label' => ['id' => 'Meta title', 'en' => 'Meta title'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:255']],
                'meta_description' => ['label' => ['id' => 'Meta description', 'en' => 'Meta description'], 'input' => 'text', 'rules' => ['nullable', 'string', 'max:320']],
            ],
            'list' => "id, 'article' as jenis_konten, judul as judul, ringkasan as ringkasan, status, penulis_id, updated_at",
            'audit' => ['jenis_konten', 'slug', 'judul', 'ringkasan', 'isi', 'jenis_artikel', 'event_id', 'media_id', 'status', 'penulis_id'],
        ],

        // A public page without a row: the stakeholder logos of the rail.
        'stakeholder' => [
            'slug' => 'stakeholder',
            'model' => null,
            'label' => ['id' => 'Stakeholder', 'en' => 'Stakeholder'],
            'placeholder' => true,
        ],

        // A public page without a row: the permit pages held by the register.
        'permit' => [
            'slug' => 'permit',
            'model' => null,
            'label' => ['id' => 'Izin', 'en' => 'Permit'],
            'placeholder' => true,
        ],
    ];

    /**
     * The eight types, in the order the map's key holds.
     *
     * @var list<string>
     */
    public static function types(): array
    {
        return array_keys(self::MAP);
    }

    /**
     * The six types that carry a row in a table.
     *
     * @var list<string>
     */
    public static function proposed(): array
    {
        return array_filter(self::types(), fn (string $type): bool => ! self::placeholder($type));
    }

    /**
     * Whether this type carries a row in a table.
     *
     * The placeholders (`stakeholder` and `permit`) render a labelled band
     * instead of a form.
     */
    public static function placeholder(string $type): bool
    {
        return (bool) (self::MAP[$type]['placeholder'] ?? false);
    }

    /**
     * The model that carries the row of one type.
     *
     * null for the placeholders.
     */
    public static function model(string $type): ?string
    {
        return self::MAP[$type]['model'] ?? null;
    }

    /**
     * The type's label pair.
     *
     * @return array{id: string, en: string}
     */
    public static function label(string $type): array
    {
        return self::MAP[$type]['label'];
    }

    /**
     * The model's own table, keyed by the type.
     */
    public static function table(string $type): ?string
    {
        $model = self::model($type);

        if ($model === null) {
            return null;
        }

        return (new $model)->getTable();
    }

    /**
     * The value of the `jenis` column the row carries: the kind the table
     * stores (`area` and `artikel`), keyed by the map's type.
     *
     * The two families share the `konten_situs` table: the union narrows the
     * rows by the kind the table holds, not by the key the map carries. The
     * placeholders carry no row, so they carry no kind.
     */
    public static function jenis(string $type): ?string
    {
        return self::MAP[$type]['jenis'] ?? null;
    }

    /**
     * The two columns the list derives the row from: the title and the summary.
     *
     * The list from the row only stores the slug; the columns are the map's
     * own (the map is the one source of truth for the list's columns).
     *
     * @return array{id: string|null, en: string|null}
     */
    public static function listColumns(string $type): array
    {
        return [
            'title' => self::MAP[$type]['listColumn'] ?? null,
            'summary' => self::MAP[$type]['summaryColumn'] ?? null,
        ];
    }

    /**
     * The fields the form carries, for one type.
     *
     * @return array<string, array{id: string, en: string, input: string, rules: array}>
     */
    public static function fields(string $type): array
    {
        return self::MAP[$type]['fields'] ?? [];
    }

    /**
     * The row's stored facts the audit carries, for one type.
     *
     * @return list<string>
     */
    public static function auditFields(string $type): array
    {
        return self::MAP[$type]['audit'] ?? ['jenis_konten', 'status'];
    }

    /**
     * The statuses the list and the queue may filter by.
     *
     * The first choice is "semua status" (the unfiltered list), the rest are the
     * statuses of the proposal flow.
     *
     * @return array<int, array{value: string, label: array{id: string, en: string}>}>
     */
    public static function statusChoices(): array
    {
        return [
            ['value' => '', 'label' => ['id' => 'Semua status', 'en' => 'All statuses']],
            ...array_map(
                fn ($status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                array_values(KontenStatus::cases()),
            ),
        ];
    }

    /**
     * The status filter's value: one of the statuses, or null for "semua".
     */
    public static function statusFilter(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (! in_array($value, array_column(KontenStatus::cases(), 'value'), true)) {
            return null;
        }

        return $value;
    }

    /**
     * The type filter's value: one of the proposed types, or null.
     */
    public static function typeFilter(string $value): ?string
    {
        if (! in_array($value, self::proposed(), true)) {
            return null;
        }

        return $value;
    }

    /**
     * The row's non-secret facts the audit carries, minus the governed columns.
     *
     * @param  array<string, mixed>|null  $fields  the row's fields, or null
     * @return array<string, mixed> the audit's non-secret copy
     */
    public static function auditValues(?array $fields): array
    {
        return Arr::except($fields, self::GOVERNED_COLUMNS);
    }

    /**
     * The frozen payload of the content snapshot -- the type, the table and the
     * row's id: the three facts that name the row for a reader of the queue.
     *
     * @return array{id: int, table: string|null, jenis_konten: string}
     */
    public static function snapshotPayload(string $type, int $id): array
    {
        return [
            'id' => $id,
            'table' => self::table($type),
            'jenis_konten' => $type,
        ];
    }

    /**
     * The resolver for the row's id -- the type and the row are a lock, not a
     * guess.
     *
     * @return array{model: class-string<Model>|null, row: ?Model}
     */
    public static function row(string $type, mixed $id): array
    {
        $model = self::model($type);

        if ($model === null) {
            return ['model' => null, 'row' => null];
        }

        return ['model' => $model, 'row' => $model::query()->whereKey($id)->first()];
    }
}
