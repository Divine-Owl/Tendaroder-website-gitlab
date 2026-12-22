<?php

namespace App\Http\Controllers\Content;

use App\Audit\AuditLogger;
use App\Content\ContentList;
use App\Content\ContentType;
use App\Enums\CatalogAvailability;
use App\Enums\JenisAcara;
use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\MediaFolder;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\Content\StoreContentRequest;
use App\Http\Requests\Content\UpdateContentRequest;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryAlbumMedia;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Support\CatalogMedia;
use App\Models\User;
use App\Support\ContentNotice;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The content workspace — the proposal flow of the public content
 * (concept/pages/content-management.md).
 *
 * The rows are the public content (the catalogue, the gallery, the promos,
 * the testimonials, the two Konten_Situs kinds) — each of them is a
 * proposal: the workspace writes it, the Owner approves or rejects it through
 * the queue of the approval centre, and the public pages read the approved
 * ones only. The form edits the row's own fields; the ringkasan textarea of
 * the form carries the reason of the change into the audit row; the row lands
 * in the proposal flow (`status = menunggu`) server-side, and one `buat`/`ubah`
 * audit row records every proposal.
 *
 * The map (`App\Content\ContentType`) carries the types, the fields the forms
 * render and the rules the requests validate them against — one source.
 *
 * The governance is the proposal flow's: the `status`, the `disetujui_oleh`
 * and the `disetujui_pada` are written by the server only — the payload can
 * never publish the row itself. A published row edited again becomes a
 * re-proposal: the row goes back into the pending.
 *
 * The gates: `read-module` on `Module::Content` for the list, `write-module`
 * for the forms and the delete — every account is refused server-side before
 * the row is read (concept/02-roles-permissions.md:85).
 */
class ContentController extends Controller
{
    /**
     * The rows every proposal list holds per page: the house's register
     * density.
     */
    private const PER_PAGE = 25;

    /**
     * The status every proposal is written to.
     */
    private const PROPOSED_STATUS = KontenStatus::Menunggu;

    /**
     * The tone of the status chips: the colour names the `--forest` and
     * `--rust` of the locked palette, the neutral ink the rows waiting for the
     * decision and the draft (concept/11-ui-visual-direction.md:263-265).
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
     * The enum columns the form's selects render, keyed by the field name.
     *
     * @var array<string, class-string<\BackedEnum>>
     */
    private const ENUM_COLUMNS = [
        'ketersediaan' => CatalogAvailability::class,
        'jenis_acara' => JenisAcara::class,
        'jenis_artikel' => JenisArtikel::class,
    ];

    /**
     * The screens' bilingual copy: one map, one key per unit, read through
     * tval() so no Indonesian literal renders on the English locale.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        // The list.
        'propose' => ['id' => 'Usulkan', 'en' => 'Propose'],
        'kind' => ['id' => 'Jenis', 'en' => 'Type'],
        'noProposals' => ['id' => 'Belum ada usulan.', 'en' => 'No proposals yet.'],
        'previous' => ['id' => 'Sebelumnya', 'en' => 'Previous'],
        'next' => ['id' => 'Berikutnya', 'en' => 'Next'],
        'pageWord' => ['id' => 'Halaman', 'en' => 'Page'],
        'ofWord' => ['id' => 'dari', 'en' => 'of'],
        // The forms.
        'save' => ['id' => 'Simpan', 'en' => 'Save'],
        'notAvailable' => ['id' => 'Belum tersedia —', 'en' => 'Not available yet —'],
        // The delete confirmation.
        'delete' => ['id' => 'Hapus', 'en' => 'Delete'],
        'thisRow' => ['id' => 'Baris ini:', 'en' => 'This row:'],
        'deleteBody' => [
            'id' => 'Baris ini keluar dari halaman publik ketika dihapus — tidak ada jalan kembali dan satu `hapus` audit baris menyimpan penunjuknya.',
            'en' => 'The row leaves the public pages when it is deleted — there is no restore path and one `hapus` audit row keeps the referent.',
        ],
    ];

    /**
     * The list of the provisions: the union of the types, the type filter and
     * the status filter, 25 rows per page.
     */
    public function index(Request $request): View
    {
        Gate::authorize('read-module', Module::Content);

        $status = ContentType::statusFilter($request->input('status', ''));
        $jenis = ContentType::typeFilter(
            $request->query('jenis', $request->query('type', '')),
        );

        $content = ContentList::query($status, $jenis)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'content_page')
            ->withQueryString();

        return view('content.index', [
            'content' => $content,
            'status' => $status,
            'jenis' => $jenis,
            'types' => ContentType::proposed(),
            'statusChoices' => ContentType::statusChoices(),
            'authorNames' => $this->authorNames($content->getCollection()),
            'statusTones' => self::STATUS_TONES,
            'notice' => ContentNotice::current(),
            // The same gate the server answers with, so the control and the
            // rule can never disagree — the Owner reads the list (its
            // read-only reviewer) and never sees the propose button.
            'canWrite' => Gate::allows('write-module', Module::Content),
            'copy' => self::COPY,
        ]);
    }

    /**
     * The empty row and the fields the type carries, or the labelled band of
     * a placeholder.
     */
    public function create(string $type): View
    {
        Gate::authorize('write-module', Module::Content);

        if (ContentType::placeholder($type)) {
            return view('content.form.placeholder', [
                'type' => $type,
                'label' => ContentType::label($type),
                'notice' => ContentNotice::current(),
                'copy' => self::COPY,
            ]);
        }

        return view('content.form.catalog', $this->formView($type));
    }

    /**
     * The edit form: the row and the fields the type carries.
     */
    public function edit(string $type, int $id): View
    {
        Gate::authorize('write-module', Module::Content);

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null) {
            abort(404, __('messages.unknown_content_row'));
        }

        return view('content.form.catalog', $this->formView($type, $resolver['row']));
    }

    /**
     * The proposal the request describes — the status and the author are set by
     * the server, so the payload carries neither of them.
     */
    public function store(StoreContentRequest $request): RedirectResponse
    {
        $type = $request->route('type');

        if (ContentType::placeholder($type)) {
            abort(404, __('messages.unknown_content_model'));
        }

        $model = ContentType::model($type);

        if ($model === null) {
            abort(404, __('messages.unknown_content_model'));
        }

        $payload = $request->validated();
        unset($payload['photos']);
        $photos = $request->file('photos', []);
        $actor = Auth::user();

        DB::transaction(function () use ($type, $model, $payload, $photos, $actor): void {
            $row = new $model;
            $row->fill($payload);
            // The proposal's status: the form never publishes the row — the
            // status is the server's, never the payload's.
            $this->propose($row, $actor);

            if ($type === 'gallery' && $row instanceof GalleryAlbum && is_array($photos) && count($photos) > 0) {
                $order = 1;
                foreach ($photos as $photo) {
                    $media = CatalogMedia::storeInFolder($photo, $actor, MediaFolder::Galeri, $row->nama_acara);
                    GalleryAlbumMedia::create([
                        'gallery_album_id' => $row->getKey(),
                        'media_id' => $media->getKey(),
                        'urutan' => $order++,
                    ]);
                }
            }

            AuditLogger::record($actor, 'buat', 'konten', $row->id, null, $this->auditValues($type, $row));
        });

        ContentNotice::flash(ContentNotice::USULAN_TERKIRIM);

        return redirect()->route('content.index', ['jenis' => $type]);
    }

    /**
     * The row the request edits: a published row edited again is a
     * re-proposal — the row goes back into the pending and the decision is
     * superseded.
     */
    public function update(UpdateContentRequest $request): RedirectResponse
    {
        $type = $request->route('type');
        $id = $request->route('id');

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null) {
            abort(404, __('messages.unknown_content_row'));
        }

        $row = $resolver['row'];
        $payload = $request->validated();
        $removeFrameIds = array_map('intval', $payload['remove_frame_ids'] ?? []);
        $frameOrders = $payload['frame_orders'] ?? [];
        unset($payload['photos'], $payload['remove_frame_ids'], $payload['frame_orders']);
        $photos = $request->file('photos', []);
        $actor = Auth::user();

        DB::transaction(function () use ($type, $row, $payload, $photos, $removeFrameIds, $frameOrders, $actor): void {
            $before = $this->auditValues($type, $row);
            $framesChanged = false;

            // A published row edited again is a re-proposal: the row goes
            // back into the pending and the decision is superseded. A rejected
            // row re-enters the queue the same way — "Simpan → usulan masuk
            // daftar menunggu Owner" — and a draft joins it too.
            if ($row->status !== KontenStatus::Menunggu) {
                $row->setAttribute('status', KontenStatus::Menunggu);
                $row->setAttribute('disetujui_oleh', null);
                $row->setAttribute('disetujui_pada', null);
                $row->setAttribute('catatan_penolakan', null);
                $this->propose($row, $actor);
            }

            $row->fill($payload);
            $row->save();

            if ($type === 'gallery' && $row instanceof GalleryAlbum) {
                if (count($removeFrameIds) > 0) {
                    $deleted = $row->frames()->whereIn('id', $removeFrameIds)->delete();
                    if ($deleted > 0) {
                        $framesChanged = true;
                    }
                }

                if (is_array($frameOrders) && count($frameOrders) > 0) {
                    foreach ($frameOrders as $frameId => $orderValue) {
                        $updated = $row->frames()->where('id', (int) $frameId)->update(['urutan' => (int) $orderValue]);
                        if ($updated > 0) {
                            $framesChanged = true;
                        }
                    }
                }

                if (is_array($photos) && count($photos) > 0) {
                    $nextOrder = ((int) $row->frames()->max('urutan')) + 1;
                    foreach ($photos as $photo) {
                        $media = CatalogMedia::storeInFolder($photo, $actor, MediaFolder::Galeri, $row->nama_acara);
                        GalleryAlbumMedia::create([
                            'gallery_album_id' => $row->getKey(),
                            'media_id' => $media->getKey(),
                            'urutan' => $nextOrder++,
                        ]);
                    }
                    $framesChanged = true;
                }
            }

            $after = $this->auditValues($type, $row);

            if ($before === $after && ! $framesChanged) {
                return;
            }

            AuditLogger::record($actor, 'ubah', 'konten', $row->id, $before, $after);
        });

        ContentNotice::flash(ContentNotice::USULAN_TERKIRIM);

        return redirect()->route('content.index', ['jenis' => $type]);
    }

    /**
     * The delete confirmation: the row itself, the label and the children the
     * delete would leave behind.
     */
    public function confirmDelete(string $type, int $id): View
    {
        Gate::authorize('write-module', Module::Content);

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null) {
            abort(404, __('messages.unknown_content_row'));
        }

        $row = $resolver['row'];

        return view('content.delete', $this->deleteView($type, $row));
    }

    /**
     * The delete: the row goes soft when the table allows it, and the audit
     * row keeps the referent.
     */
    public function destroy(string $type, int $id): RedirectResponse
    {
        Gate::authorize('write-module', Module::Content);

        $resolver = ContentType::row($type, $id);

        if ($resolver['row'] === null) {
            abort(404, __('messages.unknown_content_row'));
        }

        $row = $resolver['row'];
        $actor = Auth::user();

        DB::transaction(function () use ($type, $row, $actor): void {
            $before = $this->auditValues($type, $row);

            if (in_array(SoftDeletes::class, class_uses($row), true)) {
                $row->delete();
            } else {
                $row->forceDelete();
            }

            AuditLogger::record($actor, 'hapus', 'konten', $row->id, $before, null);
        });

        ContentNotice::flash(ContentNotice::KONTEN_DIHAPUS);

        return redirect()->route('content.index');
    }

    /**
     * The data the form carries: the fields the type carries with the values
     * the row carries, in the shape the view renders them.
     *
     * @return array<string, mixed>
     */
    private function formView(string $type, ?EloquentModel $row = null): array
    {
        $values = $row === null
            ? []
            : collect($row->getAttributes())
                ->map(fn ($value, string $name) => $value instanceof CarbonInterface
                    ? $value->toDateString()
                    : ($value instanceof \BackedEnum ? $value->value : $value))
                ->all();

        return [
            'type' => $type,
            'label' => ContentType::label($type),
            'titleColumn' => ContentType::listColumns($type)['title'],
            'row' => $row,
            'mode' => $row === null ? 'create' : 'edit',
            'action' => $row === null
                ? route('content.store', $type)
                : route('content.update', [$type, $row->id]),
            'fields' => $this->fieldOptions($type, $values),
            'notice' => ContentNotice::current(),
            // The English companions of both proposals: the create form's
            // failures carry the store keys, the edit form's the update keys.
            'english' => array_merge(
                StoreContentRequest::englishMessages(
                    session(StoreContentRequest::FAILURE_KEYS, []),
                ),
                UpdateContentRequest::englishMessages(
                    session(UpdateContentRequest::FAILURE_KEYS, []),
                ),
            ),
            'galleryFrames' => ($type === 'gallery' && $row instanceof GalleryAlbum)
                ? $row->frames()->with('media')->get()
                : collect(),
            'copy' => self::COPY,
        ];
    }

    /**
     * The fields the form carries and the values the row carries.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, array{id: string, input: string, required: bool, value: mixed, options: array}>
     */
    private function fieldOptions(string $type, array $values): array
    {
        $fields = [];

        foreach (ContentType::fields($type) as $name => $config) {
            // The enums spell themselves into the select options; the selects
            // the map names read their rows.
            $fieldOptions = $this->options($type, $name, $config['options'] ?? null);

            $fields[$name] = [
                'label' => $config['label'],
                'input' => $config['input'],
                'required' => $config['required'] ?? false,
                'value' => $values[$name] ?? null,
                'options' => $fieldOptions,
            ];
        }

        return $fields;
    }

    /**
     * The options of a select field: the enum's cases, the media rows, the
     * recorded events, the parent pages, the kind of the row.
     */
    private function options(string $type, string $name, mixed $source): array
    {
        // The enum columns: the value the row stores and the label the view
        // shows.
        foreach (self::ENUM_COLUMNS as $field => $class) {
            if ($field !== $name) {
                continue;
            }

            return collect($class::cases())->map(fn ($case): array => [
                'value' => $case->value,
                'label' => is_string($case->label()) ? $case->label() : tval($case->label()),
            ])->all();
        }

        if ($source !== null) {
            $empty = [['value' => '', 'label' => '—']];

            return match ($source) {
                'media' => array_merge(
                    $empty,
                    Media::query()->orderBy('nama')->get()->map(
                        fn (Media $row): array => [
                            'value' => (string) $row->id,
                            'label' => $row->nama,
                            'url' => $row->url(),
                            'alt' => (string) ($row->alt_text ?? ''),
                        ],
                    )->all(),
                ),
                'event' => array_merge(
                    $empty,
                    Event::query()->orderByDesc('tanggal_event')->orderByDesc('id')->get()->map(
                        fn (Event $row): array => [
                            'value' => (string) $row->id,
                            'label' => $row->nama_event,
                        ],
                    )->all(),
                ),
                'parents', 'konten_situs' => array_merge(
                    $empty,
                    KontenSitus::query()->where('jenis', KontenJenis::Area)->orderBy('judul')->get()->map(
                        fn (KontenSitus $row): array => [
                            'value' => (string) $row->id,
                            'label' => $row->judul,
                        ],
                    )->all(),
                ),
                default => [],
            };
        }

        return [];
    }

    /**
     * The data of the delete view: the row and the label the delete names.
     *
     * @return array<string, mixed>
     */
    private function deleteView(string $type, EloquentModel $row): array
    {
        return [
            'type' => $type,
            'row' => $row,
            'label' => ContentType::label($type),
            // The title the list names the row at, so the delete can voice it
            // in the heading and the body the same way.
            'titleColumn' => ContentType::listColumns($type)['title'],
            'notice' => ContentNotice::current(),
            'copy' => self::COPY,
        ];
    }

    /**
     * The rows the list derives their authors from, keyed by the author's id.
     *
     * @param  Collection|array<int, mixed>  $rows
     * @return array<int, string>
     */
    private function authorNames(mixed $rows): array
    {
        if ($rows === null || (is_iterable($rows) && $rows->count() === 0)) {
            return [];
        }

        $ids = $rows->pluck('penulis_id')->filter()->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->pluck('nama', 'id')->all();
    }

    /**
     * The rules of a failed rule to the status chart.
     */
    private function auditValues(string $type, EloquentModel $row): array
    {
        $values = [];

        foreach (ContentType::auditFields($type) as $field) {
            $value = $row->{$field} ?? null;

            if ($value !== null) {
                if ($value instanceof CarbonInterface) {
                    $value = $value->toDateString();
                }

                if ($value instanceof \BackedEnum) {
                    $value = $value->value;
                }

                $values[$field] = $value;
            }
        }

        return ['jenis_konten' => $type, ...$values];
    }

    /**
     * Apply the proposal flow's status and the author of the row.
     *
     * The three proposal-flow columns are the proposal flow's own: the status
     * is written by the controller, never by the payload.
     */
    private function propose(EloquentModel $row, ?User $actor = null): void
    {
        // The status is not always fillable on the model: `catalog_items`,
        // `promotions`, `testimonials` and `gallery_albums` refuse it, and the
        // `konten_situs` row carries it, so the controller writes it.
        $row->status = self::PROPOSED_STATUS;
        $row->penulis_id = $actor !== null ? $actor->getKey() : Auth::user()->getKey();
        $row->save();
    }
}
