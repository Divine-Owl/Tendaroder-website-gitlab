<?php

namespace App\Http\Controllers\WebManager;

use App\Audit\AuditLogger;
use App\Enums\MediaFolder;
use App\Enums\MediaKind;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebManager\ReplaceMediaRequest;
use App\Http\Requests\WebManager\StoreMediaRequest;
use App\Http\Requests\WebManager\UpdateMediaRequest;
use App\Models\AuditLog;
use App\Models\Media;
use App\Models\User;
use App\Support\DisplayVariant;
use App\Support\MediaUsage;
use App\Support\WebManagerNotice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use UnexpectedValueException;

/**
 * The Media Library (concept/pages/web-manager.md:79-102).
 *
 * Six actions over one controller: the grid, the upload, the detail, the
 * edit, the replace and the delete. Every action asks two gates — the
 * platform role and the content module's ability — because the content
 * module's write is also held by a Manager and by a Marketing Staff account
 * whose Manager switched it on, and neither may touch the media library
 * (ruling R23).
 *
 * The path of a row is written once and never changes: a replace overwrites
 * the file at the same path, so every public page that already points at the
 * image follows the change at once (ruling R4).
 */
class MediaController extends Controller
{
    /**
     * The grid's page size.
     */
    private const PER_PAGE = 25;

    /**
     * The label filter's two values: the placeholder rows and the proven
     * ones.
     */
    private const LABEL_CONTOH = 'contoh';

    private const LABEL_ASLI = 'asli';

    /**
     * The label filter's allowed values.
     *
     * @var list<string>
     */
    private const LABEL_FILTERS = [self::LABEL_CONTOH, self::LABEL_ASLI];

    /**
     * The media grid.
     *
     * Read is authorised here, on the server, on every request: the platform
     * role and the content module's read are two different questions, and
     * both must answer yes.
     */
    public function index(Request $request): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        // The three filters the specification names. An unknown value is not
        // a filter: the grid widens instead of failing, so a crafted URL
        // never breaks the screen.
        $jenis = $this->filterValue($request, 'jenis', array_column(MediaKind::cases(), 'value'));
        $label = $this->filterValue($request, 'label', self::LABEL_FILTERS);
        $folder = $this->filterValue($request, 'folder', array_column(MediaFolder::cases(), 'value'));

        $media = Media::query()
            ->when($jenis !== null, fn ($query) => $query->where('jenis', $jenis))
            ->when($label === self::LABEL_CONTOH, fn ($query) => $query->where('label_contoh', true))
            ->when($label === self::LABEL_ASLI, fn ($query) => $query->where('label_contoh', false))
            ->when($folder !== null, fn ($query) => $query->where('folder', $folder))
            // Newest first, then by id: two rows uploaded in the same second
            // keep a stable order across pages.
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            // The filters survive a page change: a visitor who narrowed the
            // grid must not land on page 2 of the whole library.
            ->withQueryString();

        return view('web-manager.media.index', [
            'media' => $media,
            'jenis' => $jenis,
            'label' => $label,
            'folder' => $folder,
            'jenisOptions' => MediaKind::cases(),
            'folderOptions' => MediaFolder::cases(),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The upload form.
     */
    public function create(): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.media.create', [
            'folderOptions' => MediaFolder::cases(),
            // The English companion of a failed field is resolved from the
            // stable rule keys the request remembered, so the copy survives a
            // reworded Indonesian message.
            'english' => StoreMediaRequest::englishMessages(session(StoreMediaRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Store the upload the request describes.
     *
     * The file lands first and the row follows: the row and its audit row
     * commit together or not at all, and a failed transaction removes the
     * file it just wrote — a row without an audit row, and a file without a
     * row, are the two halves of the same divergence.
     */
    public function store(StoreMediaRequest $request): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        $file = $request->file('berkas');
        $folder = MediaFolder::from((string) $request->input('folder'));
        $extension = $this->extensionFor($file);

        $path = Storage::disk('media')->putFileAs(
            'media/'.$folder->value,
            $file,
            Str::ulid().'.'.$extension,
        );

        if ($path === false) {
            throw new UnexpectedValueException('The uploaded file could not be stored.');
        }

        try {
            $media = DB::transaction(function () use ($actor, $request, $file, $folder, $extension, $path): Media {
                [$lebar, $tinggi] = $this->dimensions($path);

                $media = Media::create([
                    // The name is the uploaded file's own name; the path is
                    // the ULID the server chose (ruling R4).
                    'nama' => $file->getClientOriginalName(),
                    'path' => $path,
                    'disk' => 'media',
                    'mime_type' => $file->getMimeType(),
                    'ekstensi' => $extension,
                    'ukuran' => $file->getSize(),
                    // The upload is images only (ruling R9).
                    'jenis' => MediaKind::Gambar,
                    'folder' => $folder,
                    'alt_text' => (string) $request->input('alt_text'),
                    'label_contoh' => $request->boolean('label_contoh'),
                    'lebar' => $lebar,
                    'tinggi' => $tinggi,
                    'diunggah_oleh' => $actor->getKey(),
                ]);

                // The vocabulary is closed: a creation is `buat` on the
                // `media` entity, the actor is the signed-in account, and the
                // payload holds the file's facts only.
                AuditLogger::record($actor, 'buat', 'media', $media->id, null, $this->mediaPayload($media));

                return $media;
            });
        } catch (\Throwable $exception) {
            // The row is gone, so the file it was written for goes too.
            Storage::disk('media')->delete($path);

            throw $exception;
        }

        // The display variant is a file write like the upload itself, so it
        // stays outside the transaction: a variant that cannot be written
        // must not fail the store. The row keeps its original until the
        // variant exists, and the failure is logged.
        try {
            DisplayVariant::ensure($media);
        } catch (\Throwable $exception) {
            Log::warning('Could not write the display variant for a stored media.', [
                'media_id' => $media->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }

        WebManagerNotice::flash(WebManagerNotice::MEDIA_TERSIMPAN);

        return redirect()->route('admin.media.show', $media);
    }

    /**
     * The detail screen: the picture, its facts and its history.
     *
     * The history is the row's own audit rows read back — no second table —
     * and each replace's previous version is named by the path the audit row
     * kept (ruling R5).
     */
    public function show(Media $media): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('read-module', Module::Content);

        $history = AuditLog::query()
            ->where('entity', 'media')
            ->where('entity_id', $media->id)
            ->orderByDesc('timestamp')
            ->orderByDesc('id')
            ->get();

        return view('web-manager.media.show', [
            'media' => $media,
            'history' => $history,
            // The actors are resolved in one query for the whole history,
            // not one per row (the Phase 2 pattern).
            'actorNames' => $this->actorNames($history),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * The edit form: the alt text, the folder and the "contoh" label.
     */
    public function edit(Media $media): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.media.edit', [
            'media' => $media,
            'folderOptions' => MediaFolder::cases(),
            'english' => UpdateMediaRequest::englishMessages(session(UpdateMediaRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Apply the fields the request describes.
     *
     * The change and its audit row commit together or not at all: a change
     * that was never audited is what the audit log exists to prevent.
     */
    public function update(UpdateMediaRequest $request, Media $media): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();

        DB::transaction(function () use ($request, $media, $actor): void {
            // The values as they were, captured before the change, so the
            // audit row carries the real before state and not the new one.
            $before = $this->mediaPayload($media);

            $media->fill([
                'alt_text' => (string) $request->input('alt_text'),
                'folder' => MediaFolder::from((string) $request->input('folder')),
                'label_contoh' => $request->boolean('label_contoh'),
            ])->save();

            AuditLogger::record($actor, 'ubah', 'media', $media->id, $before, $this->mediaPayload($media));
        });

        WebManagerNotice::flash(WebManagerNotice::MEDIA_TERSIMPAN);

        return redirect()->route('admin.media.show', $media);
    }

    /**
     * The replace form.
     */
    public function replaceForm(Media $media): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return view('web-manager.media.replace', [
            'media' => $media,
            // A row whose file is gone cannot keep its previous version, so
            // the screen says so instead of promising a history it cannot
            // write.
            'missingNotice' => Storage::disk('media')->exists($media->path)
                ? null
                : WebManagerNotice::COPY[WebManagerNotice::MEDIA_TIDAK_DITEMUKAN],
            'english' => ReplaceMediaRequest::englishMessages(session(ReplaceMediaRequest::FAILURE_KEYS, [])),
        ]);
    }

    /**
     * Replace the picture with a new one.
     *
     * The path never changes: the new file is written to a temporary path and
     * renamed over the old one, so every public page that already shows the
     * image follows the change at once. The old file is copied into the
     * row's history first, and the audit row names it (ruling R4, R5).
     */
    public function replace(ReplaceMediaRequest $request, Media $media): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $actor = Auth::user();
        $disk = Storage::disk('media');
        $file = $request->file('berkas');
        $extension = $this->extensionFor($file);

        if (! $disk->exists($media->path)) {
            // Without the old file there is no previous version to keep, so
            // the replace refuses rather than losing the history.
            WebManagerNotice::flash(WebManagerNotice::MEDIA_TIDAK_DITEMUKAN);

            return redirect()->route('admin.media.show', $media);
        }

        $versionPath = 'media/versions/'.$media->id.'/'.now()->format('YmdHis').'-'.$media->nama;

        $disk->copy($media->path, $versionPath);

        $temporaryPath = $disk->putFileAs('media/tmp', $file, Str::ulid().'.'.$extension);

        if ($temporaryPath === false) {
            throw new UnexpectedValueException('The uploaded file could not be stored.');
        }

        try {
            $disk->move($temporaryPath, $media->path);
        } catch (\Throwable $exception) {
            $disk->delete($temporaryPath);

            throw $exception;
        }

        // A replace can change the extension, so this version's display
        // variant may carry a different format than the previous one's. The
        // stale variant is removed while the row still names the old format,
        // and the new one is written after the row moves on.
        $variant = $media->variantPath();

        if ($disk->exists($variant)) {
            $disk->delete($variant);
        }

        try {
            DB::transaction(function () use ($actor, $request, $file, $extension, $media, $versionPath): void {
                // The values as they were, plus the path the previous
                // version was kept at: that is what the history shows.
                $before = $this->mediaPayload($media);
                $before['path_versi'] = $versionPath;

                [$lebar, $tinggi] = $this->dimensions($media->path);

                $media->fill([
                    'nama' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'ekstensi' => $extension,
                    'ukuran' => Storage::disk('media')->size($media->path),
                    'lebar' => $lebar,
                    'tinggi' => $tinggi,
                    'alt_text' => (string) $request->input('alt_text'),
                ])->save();

                AuditLogger::record($actor, 'ubah', 'media', $media->id, $before, $this->mediaPayload($media));
            });
        } catch (\Throwable $exception) {
            // The row was not changed, so the file it points at must not be
            // either: the previous version is put back, and the copy that
            // served as the backup goes with it — a version file that no
            // audit row names is the same divergence the audit log exists to
            // prevent.
            $disk->copy($versionPath, $media->path);
            $disk->delete($versionPath);

            throw $exception;
        }

        // The variant rewrite follows the same policy as the store: it is a
        // file write outside the transaction, so a failure must not fail the
        // replace. The site falls back to the new original until the variant
        // exists, and the failure is logged.
        try {
            DisplayVariant::ensure($media);
        } catch (\Throwable $exception) {
            Log::warning('Could not rewrite the display variant for a replaced media.', [
                'media_id' => $media->getKey(),
                'exception' => $exception->getMessage(),
            ]);
        }

        WebManagerNotice::flash(WebManagerNotice::MEDIA_DIGANTI);

        return redirect()->route('admin.media.show', $media);
    }

    /**
     * The delete-confirmation screen.
     *
     * The screen names the places the media is used, because a delete that
     * would leave a broken page behind is refused rather than performed.
     */
    public function confirmDelete(Media $media): View
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        $references = MediaUsage::references($media);

        return view('web-manager.media.delete', [
            'media' => $media,
            'references' => $references,
            'usageCount' => count($references),
            'notice' => WebManagerNotice::current(),
        ]);
    }

    /**
     * Delete the media row.
     *
     * A row that is still in use is not deleted: the visitor is sent back to
     * the screen that names the places, and nothing changes. An unused row is
     * soft-deleted and audited, and its file stays on disk — the row is
     * recoverable and the audit rows keep their referent (ruling R8).
     */
    public function destroy(Media $media): RedirectResponse
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        if (MediaUsage::count($media) > 0) {
            WebManagerNotice::flash(WebManagerNotice::MEDIA_DIPAKAI);

            return redirect()->route('admin.media.delete', $media);
        }

        $actor = Auth::user();

        DB::transaction(function () use ($actor, $media): void {
            // The values as they were, captured before the delete, so the
            // row carries the real before state.
            $before = $this->mediaPayload($media);

            $media->delete();

            AuditLogger::record($actor, 'hapus', 'media', $media->id, $before, null);
        });

        WebManagerNotice::flash(WebManagerNotice::MEDIA_DIHAPUS);

        return redirect()->route('admin.media.index');
    }

    /**
     * The media row's facts, in the ratified order.
     *
     * The payload is the before/after state of an audit row: the kind and the
     * folder are their stored values, the label is a boolean and the size is
     * the byte count. The payload carries no secret and no binary — a path
     * and a size only.
     *
     * @return array<string, mixed>
     */
    private function mediaPayload(Media $media): array
    {
        return [
            'nama' => $media->nama,
            'path' => $media->path,
            'jenis' => $media->jenis->value,
            'folder' => $media->folder->value,
            'alt_text' => $media->alt_text,
            'label_contoh' => $media->label_contoh,
            'ukuran' => $media->ukuran,
        ];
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
     * The width and the height of the stored file.
     *
     * The dimensions are read from the file itself, never taken from the
     * payload: a client cannot claim a size its picture does not have.
     *
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(string $path): array
    {
        $dimensions = @getimagesize(Storage::disk('media')->path($path));

        if ($dimensions === false) {
            return [null, null];
        }

        return [$dimensions[0] ?? null, $dimensions[1] ?? null];
    }

    /**
     * The extension the stored file gets.
     *
     * The extension is derived from the file's own mime type — the one the
     * rules already accepted — so a crafted filename never writes another
     * format's extension into the public path.
     */
    private function extensionFor(UploadedFile $file): string
    {
        $extension = $file->guessExtension();

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new UnexpectedValueException('The uploaded file is not an accepted image format.');
        }

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    /**
     * The filter value the request carries, or null when it carries none.
     *
     * The value is checked against the allowed ones with the same rule the
     * forms use; an unknown value is not a filter, so the grid widens instead
     * of failing.
     *
     * @param  list<string>  $allowed
     */
    private function filterValue(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        $validator = Validator::make([$key => $value], [
            $key => ['nullable', Rule::in($allowed)],
        ]);

        if ($validator->fails()) {
            return null;
        }

        return $validator->validated()[$key] ?? null;
    }
}
