<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesMediaFields;
use App\Models\User;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The upload form's payload (concept/pages/web-manager.md:83-84).
 *
 * The file, the alt text, the folder and the "contoh" label. The alt text is
 * required before the row is written, the file is an image of at most ten
 * megabytes, and the folder is one of the five the library files rows under.
 */
#[RedirectToRoute('admin.media.create')]
class StoreMediaRequest extends FormRequest
{
    use HandlesMediaFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms
     * must not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'media_create_failure_keys';

    /**
     * The bilingual copy of every upload failure, keyed by the stable rule
     * key. The Indonesian line is the one the validator shows; the English
     * line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'berkas.required' => ['id' => 'Berkas wajib diunggah', 'en' => 'The file is required'],
        'berkas.file' => ['id' => 'Berkas tidak valid', 'en' => 'The file is not valid'],
        'berkas.image' => ['id' => 'Berkas harus berupa gambar', 'en' => 'The file must be an image'],
        'berkas.mimes' => ['id' => 'Format harus JPG, PNG, atau WebP', 'en' => 'The format must be JPG, PNG or WebP'],
        'berkas.max' => ['id' => 'Ukuran maksimal 10 MB', 'en' => 'The size may be at most 10 MB'],
        'alt_text.required' => ['id' => 'Teks alt wajib diisi', 'en' => 'The alt text is required'],
        'alt_text.string' => ['id' => 'Teks alt tidak valid', 'en' => 'The alt text is not valid'],
        'alt_text.max' => ['id' => 'Teks alt maksimal 255 karakter', 'en' => 'The alt text may be at most 255 characters'],
        'folder.required' => ['id' => 'Folder wajib dipilih', 'en' => 'The folder is required'],
        'folder.enum' => [
            'id' => 'Folder harus salah satu dari Hero, Katalog, Galeri, Promo, OG, atau Tentang',
            'en' => 'The folder must be one of Hero, Catalogue, Gallery, Promo, OG or About',
        ],
        'label_contoh.boolean' => ['id' => 'Label contoh tidak valid', 'en' => 'The placeholder label is not valid'],
    ];

    /**
     * Only the platform role may upload, and only with the content module's
     * write.
     *
     * The two gates are called here, before the rules run, so an account that
     * holds the ability but is not the platform role gets a 403 instead of a
     * validation error it could use to probe the form. The controller calls
     * the same gates again, so every mutating route authorises before it
     * acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The rules an upload payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'berkas' => $this->mediaFileRules(),
            'alt_text' => $this->mediaAltTextRules(),
            'folder' => $this->mediaFolderRules(),
            'label_contoh' => $this->mediaLabelRules(),
        ];
    }
}
