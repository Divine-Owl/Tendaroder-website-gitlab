<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Enums\KontenStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\StoreContentRequest;
use App\Http\Requests\WebManager\UpdateContentRequest;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\KontenSitus;
use App\Models\Media;
use App\Models\User;
use App\Support\WebManagerNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The content editor (concept/pages/web-manager.md:104-117).
 *
 * The Web Manager writes the site's own service-area pages and blog
 * articles, and what it writes goes live at once: there is no pending
 * state for this role (ruling R17). The status and the author are set by
 * the server, never by the payload.
 *
 * The history is the row's own `ubah` audit rows — no second table — and a
 * restore re-applies the old values and writes a **new** `ubah` row, so
 * the log stays append-only (ruling R5).
 */
class ContentController extends Controller
{
    /**
     * The list's page size.
     */
    private const PER_PAGE = 25;

    /**
     * The tone of the status chip, by the status's own value.
     *
     * The chip always carries its text: colour is never the only signal, so
     * the tone is an addition to the label and never a replacement of it.
     * The two tones are the locked direction's own — forest for the state
     * that is approved, rust for the one that is rejected.
     *
     * @var array<string, string>
     */
    private const STATUS_TONES = [
        'draf' => 'text-ink-70',
        'menunggu' => 'text-ink-70',
        'disetujui' => 'text-forest',
        'ditolak' => 'text-rust',
    ];

    /**
     * The fields a content row is made of.
     *
     * The same set is written, compared and audited, so an edit's audit
     * row can never carry a field the row does not have.
     *
     * @var list<string>
     */
    private const FIELDS = [
        'jenis',
        'slug',
        'judul',
        'ringkasan',
        'isi',
        'jenis_artikel',
        'event_id',
        'parent_id',
        'media_id',
        'meta_title',
        'meta_description',
        'judul_en',
        'ringkasan_en',
        'isi_en',
        'meta_title_en',
        'meta_description_en',
    ];

    /**
     * The content list.
     *
     * Read is authorised here, on the server, on every request: the
     * platform role and the content module's read are two different
     * questions, and both must answer yes.
     */
    public function index(Request $request): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        // The kind filter. An unknown value is not a filter: the list
        // widens instead of failing, so a crafted URL never breaks the
        // screen.
        $jenis = $this->filterValue($request);

        $konten = KontenSitus::query()
            ->when($jenis !== null, fn ($query) => $query->where('jenis', $jenis))
            // The newest first, then by id: two rows written in the same
            // second keep a stable order across pages.
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            // The filter survives a page change: a visitor who narrowed
            // the list must not land on page 2 of the whole list.
            ->withQueryString();

        return view('web-manager.content.index', [
            'konten' => $konten,
            'jenis' => $jenis,
            'jenisOptions' => KontenJenis::cases(),
            'statusTones' => self::STATUS_TONES,
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The create form: the empty row and the choices the fields offer.
     */
    public function create(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.content.form', [
            'konten' => new KontenSitus,
            'mode' => 'create',
            'mediaOptions' => $this->mediaOptions(),
            'eventOptions' => $this->eventOptions(),
            'parentOptions' => $this->parentOptions(),
            'jenisOptions' => KontenJenis::cases(),
            'jenisArtikelOptions' => JenisArtikel::cases(),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives
            // a reworded Indonesian message.
            'english' => StoreContentRequest::englishMessages(session(StoreContentRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Store the content the request describes.
     *
     * The row and its audit row commit together or not at all: a change
     * that was never audited is exactly what the audit log exists to
     * prevent.
     */
    public function store(StoreContentRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        $konten = DB::transaction(function () use ($request, $actor): KontenSitus {
            $konten = KontenSitus::create([
                ...$this->contentValues($request),
                // The Web Manager's own write is live, and the author is
                // the account that wrote it (ruling R17). Neither is a
                // field of the payload.
                'status' => KontenStatus::Disetujui,
                'penulis_id' => $actor->getKey(),
            ]);

            AuditLogger::record($actor, 'buat', 'konten', $konten->id, null, [
                'jenis' => $konten->jenis->value,
                'slug' => $konten->slug,
                'judul' => $konten->judul,
                'status' => $konten->status->value,
                'penulis_id' => $konten->penulis_id,
            ]);

            return $konten;
        });

        WebManagerNotice::flash(WebManagerNotice::KONTEN_TERSIMPAN);

        return redirect()->route('admin.content.show', $konten);
    }

    /**
     * The detail screen: the row, its facts and its last changes.
     */
    public function show(KontenSitus $konten): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $history = $this->historyRows($konten)->limit(5)->get();

        return view('web-manager.content.show', [
            'konten' => $konten,
            'children' => $konten->anak()->orderBy('judul')->get(),
            'history' => $history,
            // The actors are resolved in one query for the whole history,
            // not one per row (the Phase 2 pattern).
            'actorNames' => $this->actorNames($history),
            'statusTones' => self::STATUS_TONES,
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The edit form: the row and the choices the fields offer.
     */
    public function edit(KontenSitus $konten): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.content.form', [
            'konten' => $konten,
            'mode' => 'edit',
            'mediaOptions' => $this->mediaOptions(),
            'eventOptions' => $this->eventOptions(),
            'parentOptions' => $this->parentOptions($konten),
            'jenisOptions' => KontenJenis::cases(),
            'jenisArtikelOptions' => JenisArtikel::cases(),
            'english' => UpdateContentRequest::englishMessages(session(UpdateContentRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The change and its audit row commit together or not at all, and the
     * audit row carries only the fields that changed: a row that changed
     * nothing is not a change.
     */
    public function update(UpdateContentRequest $request, KontenSitus $konten): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $konten, $actor): void {
            $values = $this->contentValues($request);

            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            [$before, $after] = $this->changedFields($konten, $values);

            if ($before === []) {
                return;
            }

            $konten->fill($values)->save();

            AuditLogger::record($actor, 'ubah', 'konten', $konten->id, $before, $after);
        });

        WebManagerNotice::flash(WebManagerNotice::KONTEN_TERSIMPAN);

        return redirect()->route('admin.content.show', $konten);
    }

    /**
     * The whole history of the row: every change, newest first.
     */
    public function history(KontenSitus $konten): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $history = $this->historyRows($konten)->get();

        return view('web-manager.content.history', [
            'konten' => $konten,
            'history' => $history,
            'actorNames' => $this->actorNames($history),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Restore the values an earlier change replaced.
     *
     * The restore is a change of its own: it applies the old values and
     * writes a **new** `ubah` row, so the log is never rewritten
     * (ruling R5). A version whose hero image is gone is refused rather
     * than restored with a broken picture.
     */
    public function restore(KontenSitus $konten, int $log): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        // The log row must be one of this row's own changes: a log row of
        // another content row is not a resource of this route at all.
        $row = AuditLog::query()
            ->whereKey($log)
            ->where('entity', 'konten')
            ->where('entity_id', $konten->id)
            ->where('action', 'ubah')
            ->first();

        if ($row === null) {
            abort(404);
        }

        $values = array_intersect_key($row->before_value ?? [], array_flip(self::FIELDS));

        if (! $this->mediaStillExists($values)) {
            WebManagerNotice::flash(WebManagerNotice::KONTEN_GAGAL_DIPULIHKAN);

            return redirect()->route('admin.content.history', $konten);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($konten, $values, $actor): void {
            $before = [];
            $after = [];

            foreach ($values as $field => $value) {
                $before[$field] = $this->plainValue($konten->{$field});
                $after[$field] = $value;
            }

            $konten->fill($values)->save();

            AuditLogger::record($actor, 'ubah', 'konten', $konten->id, $before, $after);
        });

        WebManagerNotice::flash(WebManagerNotice::KONTEN_DIPULIHKAN);

        return redirect()->route('admin.content.show', $konten);
    }

    /**
     * The delete-confirmation screen.
     *
     * The screen names the child pages, because a delete that would leave
     * an orphan behind is refused rather than performed.
     */
    public function confirmDelete(KontenSitus $konten): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.content.delete', [
            'konten' => $konten,
            'children' => $konten->anak()->orderBy('judul')->get(),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Delete the content row.
     *
     * The row is removed for good: the table has no `deleted_at`, and the
     * audit row keeps the content's full text in its before state — the
     * record the specification wants. A row that still has child pages is
     * not deleted at all: the visitor is sent back to the screen that
     * names them, and nothing changes.
     */
    public function destroy(KontenSitus $konten): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        if ($konten->anak()->exists()) {
            WebManagerNotice::flash(WebManagerNotice::KONTEN_BER_ANAK);

            return redirect()->to(route('admin.content.delete', $konten), 303);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($konten, $actor): void {
            // The values as they were, captured before the delete, so the
            // row carries the real before state.
            $before = $this->rowValues($konten);

            $konten->delete();

            AuditLogger::record($actor, 'hapus', 'konten', $konten->id, $before, null);
        });

        WebManagerNotice::flash(WebManagerNotice::KONTEN_DIHAPUS);

        return redirect()->route('admin.content.index');
    }

    /**
     * The row's own change history, newest first.
     */
    private function historyRows(KontenSitus $konten): Builder
    {
        return AuditLog::query()
            ->where('entity', 'konten')
            ->where('entity_id', $konten->id)
            ->where('action', 'ubah')
            ->orderByDesc('timestamp')
            ->orderByDesc('id');
    }

    /**
     * The submitted values, in the row's own shape.
     *
     * @return array<string, mixed>
     */
    private function contentValues(StoreContentRequest|UpdateContentRequest $request): array
    {
        return [
            'jenis' => $request->input('jenis'),
            'slug' => $request->input('slug'),
            'judul' => $request->input('judul'),
            'ringkasan' => $request->input('ringkasan'),
            'isi' => $request->input('isi'),
            'jenis_artikel' => $this->nullableString($request->input('jenis_artikel')),
            'event_id' => $this->nullableId($request->input('event_id')),
            'parent_id' => $this->nullableId($request->input('parent_id')),
            'media_id' => $this->nullableId($request->input('media_id')),
            'meta_title' => $this->nullableString($request->input('meta_title')),
            'meta_description' => $this->nullableString($request->input('meta_description')),
            'judul_en' => $this->nullableString($request->input('judul_en')),
            'ringkasan_en' => $this->nullableString($request->input('ringkasan_en')),
            'isi_en' => $this->nullableString($request->input('isi_en')),
            'meta_title_en' => $this->nullableString($request->input('meta_title_en')),
            'meta_description_en' => $this->nullableString($request->input('meta_description_en')),
        ];
    }

    /**
     * The row's values as the audit row carries them.
     *
     * @return array<string, mixed>
     */
    private function rowValues(KontenSitus $konten): array
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $values[$field] = $this->plainValue($konten->{$field});
        }

        return $values;
    }

    /**
     * The fields that changed, before and after.
     *
     * @param  array<string, mixed>  $values
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function changedFields(KontenSitus $konten, array $values): array
    {
        $before = [];
        $after = [];

        foreach (self::FIELDS as $field) {
            $current = $this->plainValue($konten->{$field});

            if ($current !== ($values[$field] ?? null)) {
                $before[$field] = $current;
                $after[$field] = $values[$field] ?? null;
            }
        }

        return [$before, $after];
    }

    /**
     * The plain value of a field: the enum's own value, or the field itself.
     *
     * The audit row carries the stored text, never an enum object: a JSON
     * payload cannot hold one, and a reader must see what the database holds.
     */
    private function plainValue(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    /**
     * Whether the media an old version names is still there.
     *
     * @param  array<string, mixed>  $values
     */
    private function mediaStillExists(array $values): bool
    {
        $mediaId = $values['media_id'] ?? null;

        if ($mediaId === null || $mediaId === '') {
            return true;
        }

        return Media::query()->whereKey($mediaId)->exists();
    }

    /**
     * The media the hero field may point at: the live rows.
     *
     * @return \Illuminate\Support\Collection<int, Media>
     */
    private function mediaOptions(): \Illuminate\Support\Collection
    {
        return Media::query()->orderBy('nama')->get();
    }

    /**
     * The events a case study may recap: the live rows.
     *
     * @return \Illuminate\Support\Collection<int, Event>
     */
    private function eventOptions(): \Illuminate\Support\Collection
    {
        return Event::query()->orderByDesc('tanggal_event')->orderByDesc('id')->get();
    }

    /**
     * The pages a page may hang under: the live area rows.
     *
     * The row being edited is never one of them, and neither is anything
     * below it: a parent that is a descendant would make the chain endless,
     * and the form must not offer a choice the server would refuse.
     *
     * @return \Illuminate\Support\Collection<int, KontenSitus>
     */
    private function parentOptions(?KontenSitus $row = null): \Illuminate\Support\Collection
    {
        $excluded = $row === null ? [] : $this->descendantIds($row);

        return KontenSitus::query()
            ->where('jenis', KontenJenis::Area->value)
            ->when($excluded !== [], fn ($query) => $query->whereNotIn('id', $excluded))
            ->orderBy('judul')
            ->get();
    }

    /**
     * The row itself and every row below it.
     *
     * The walk is breadth-first and every row is visited once, so a chain
     * that was already broken cannot make the query loop.
     *
     * @return list<int>
     */
    private function descendantIds(KontenSitus $row): array
    {
        $ids = [$row->id];
        $frontier = [$row->id];

        while ($frontier !== []) {
            $children = KontenSitus::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->reject(fn ($id): bool => in_array($id, $ids, true))
                ->values()
                ->all();

            if ($children === []) {
                break;
            }

            $ids = [...$ids, ...$children];
            $frontier = $children;
        }

        return $ids;
    }

    /**
     * The actor names of the history rows, keyed by account id.
     *
     * `AuditLog` has no `actor()` relation, so the names are resolved in one
     * query for the whole history rather than one per row.
     *
     * @param  Collection<int, AuditLog>  $history
     * @return array<int, string>
     */
    private function actorNames(Collection $history): array
    {
        $ids = $history->pluck('actor_id')->filter()->unique()->values()->all();

        if ($ids === []) {
            return [];
        }

        return User::query()->whereIn('id', $ids)->pluck('nama', 'id')->all();
    }

    /**
     * The kind the list is filtered by, or null when it is not filtered.
     */
    private function filterValue(Request $request): ?string
    {
        $value = $request->query('jenis');

        if (! is_string($value) || $value === '' || $value === 'all') {
            return null;
        }

        $validator = Validator::make(['jenis' => $value], [
            'jenis' => ['nullable', Rule::in(array_column(KontenJenis::cases(), 'value'))],
        ]);

        if ($validator->fails()) {
            return null;
        }

        return $validator->validated()['jenis'] ?? null;
    }

    /**
     * A submitted id, or null when the field was left empty.
     */
    private function nullableId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    /**
     * A submitted string, or null when the field was left empty.
     */
    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
