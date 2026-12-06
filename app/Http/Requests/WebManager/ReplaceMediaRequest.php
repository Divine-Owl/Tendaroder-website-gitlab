<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesMediaFields;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The replace form's payload (concept/pages/web-manager.md:87-88).
 *
 * The new picture and its alt text. The alt text is required here too: a new
 * picture needs an honest description, and the old one describes the file
 * that is being replaced.
 */
class ReplaceMediaRequest extends FormRequest
{
    use HandlesMediaFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the upload screen's: the two forms
     * must not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'media_replace_failure_keys';

    /**
     * The bilingual copy of every replace failure, keyed by the stable rule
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
    ];

    /**
     * Only the platform role may replace, and only with the content module's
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
     * The rules a replace payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'berkas' => $this->mediaFileRules(),
            'alt_text' => $this->mediaAltTextRules(),
        ];
    }

    /**
     * The screen a failed submit returns to.
     *
     * The replace route carries the media row, so the framework's own
     * resolution — which knows the route but not its parameter — cannot answer
     * here.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.media.replace', $this->route('media'));
    }
}
