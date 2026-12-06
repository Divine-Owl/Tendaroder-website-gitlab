<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The configuration form's payload (concept/pages/web-manager.md:131-149).
 *
 * The screen edits the site's own settings: the identity, the contact
 * details, the two menus, the language and the SEO block. The appearance
 * group is **not** part of the payload: the visual tokens are the locked
 * direction's values, displayed and never edited (ruling R16), so there is
 * no rule here that could accept one.
 *
 * The menus are ordered lists of label/path pairs. A row is either filled
 * completely or not at all, and a path points at the site's own pages — a
 * row that names a label without a path is a dead link, and a path to
 * another site is not a menu of this one.
 */
class UpdateSettingsRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'site_settings_failure_keys';

    /**
     * The bilingual copy of every configuration failure, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'nama.required' => ['id' => 'Nama wajib diisi', 'en' => 'The name is required'],
        'nama.string' => ['id' => 'Nama tidak valid', 'en' => 'The name is not valid'],
        'nama.max' => ['id' => 'Nama maksimal 255 karakter', 'en' => 'The name may be at most 255 characters'],
        'tagline_id.string' => ['id' => 'Tagline bahasa Indonesia tidak valid', 'en' => 'The Indonesian tagline is not valid'],
        'tagline_id.max' => ['id' => 'Tagline bahasa Indonesia maksimal 255 karakter', 'en' => 'The Indonesian tagline may be at most 255 characters'],
        'tagline_en.string' => ['id' => 'Tagline bahasa Inggris tidak valid', 'en' => 'The English tagline is not valid'],
        'tagline_en.max' => ['id' => 'Tagline bahasa Inggris maksimal 255 karakter', 'en' => 'The English tagline may be at most 255 characters'],
        'logo_media_id.exists' => ['id' => 'Logo harus berasal dari Pustaka Media', 'en' => 'The logo must come from the Media Library'],
        'favicon_media_id.exists' => ['id' => 'Favicon harus berasal dari Pustaka Media', 'en' => 'The favicon must come from the Media Library'],
        'hero_media_id.exists' => ['id' => 'Foto hero harus berasal dari Pustaka Media', 'en' => 'The hero photo must come from the Media Library'],
        'whatsapp.required' => ['id' => 'Nomor WhatsApp wajib diisi', 'en' => 'The WhatsApp number is required'],
        'whatsapp.regex' => ['id' => 'Nomor WhatsApp harus berupa nomor telepon', 'en' => 'The WhatsApp number must be a phone number'],
        'email.email' => ['id' => 'Email tidak valid', 'en' => 'The email address is not valid'],
        'email.max' => ['id' => 'Email maksimal 255 karakter', 'en' => 'The email address may be at most 255 characters'],
        'alamat.string' => ['id' => 'Alamat tidak valid', 'en' => 'The address is not valid'],
        'alamat.max' => ['id' => 'Alamat maksimal 500 karakter', 'en' => 'The address may be at most 500 characters'],
        'sosial.instagram.url' => ['id' => 'Tautan Instagram harus berupa URL', 'en' => 'The Instagram link must be a URL'],
        'sosial.instagram.max' => ['id' => 'Tautan Instagram maksimal 255 karakter', 'en' => 'The Instagram link may be at most 255 characters'],
        'sosial.facebook.url' => ['id' => 'Tautan Facebook harus berupa URL', 'en' => 'The Facebook link must be a URL'],
        'sosial.facebook.max' => ['id' => 'Tautan Facebook maksimal 255 karakter', 'en' => 'The Facebook link may be at most 255 characters'],
        'sosial.youtube.url' => ['id' => 'Tautan YouTube harus berupa URL', 'en' => 'The YouTube link must be a URL'],
        'sosial.youtube.max' => ['id' => 'Tautan YouTube maksimal 255 karakter', 'en' => 'The YouTube link may be at most 255 characters'],
        'menu_utama.array' => ['id' => 'Menu utama tidak valid', 'en' => 'The main menu is not valid'],
        'menu_utama.max' => ['id' => 'Menu utama maksimal lima baris', 'en' => 'The main menu may hold five rows at most'],
        'menu_utama.baris_menu_lengkap' => ['id' => 'Setiap baris menu harus lengkap: label Indonesia, label Inggris, dan path', 'en' => 'Every menu row must be complete: the Indonesian label, the English label and the path'],
        'menu_utama.path_menu_relatif' => ['id' => 'Path menu harus diawali /', 'en' => 'A menu path must begin with /'],
        'menu_footer.array' => ['id' => 'Menu footer tidak valid', 'en' => 'The footer menu is not valid'],
        'menu_footer.max' => ['id' => 'Menu footer maksimal tiga baris', 'en' => 'The footer menu may hold three rows at most'],
        'menu_footer.baris_menu_lengkap' => ['id' => 'Setiap baris menu harus lengkap: label Indonesia, label Inggris, dan path', 'en' => 'Every menu row must be complete: the Indonesian label, the English label and the path'],
        'menu_footer.path_menu_relatif' => ['id' => 'Path menu harus diawali /', 'en' => 'A menu path must begin with /'],
        'bahasa_default.in' => ['id' => 'Bahasa utama harus Bahasa Indonesia', 'en' => 'The primary language must be Indonesian'],
        'toggle_en.boolean' => ['id' => 'Pilihan bahasa Inggris tidak valid', 'en' => 'The English toggle is not valid'],
        'seo_judul.required' => ['id' => 'Judul SEO wajib diisi', 'en' => 'The SEO title is required'],
        'seo_judul.string' => ['id' => 'Judul SEO tidak valid', 'en' => 'The SEO title is not valid'],
        'seo_judul.max' => ['id' => 'Judul SEO maksimal 255 karakter', 'en' => 'The SEO title may be at most 255 characters'],
        'seo_deskripsi.required' => ['id' => 'Deskripsi SEO wajib diisi', 'en' => 'The SEO description is required'],
        'seo_deskripsi.string' => ['id' => 'Deskripsi SEO tidak valid', 'en' => 'The SEO description is not valid'],
        'seo_deskripsi.max' => ['id' => 'Deskripsi SEO maksimal 320 karakter', 'en' => 'The SEO description may be at most 320 characters'],
        'seo_gambar_media_id.exists' => ['id' => 'Gambar berbagi harus berasal dari Pustaka Media', 'en' => 'The share image must come from the Media Library'],
        'canonical_dasar.url' => ['id' => 'Canonical dasar harus berupa URL', 'en' => 'The base canonical must be a URL'],
        'canonical_dasar.max' => ['id' => 'Canonical dasar maksimal 255 karakter', 'en' => 'The base canonical may be at most 255 characters'],
    ];

    /**
     * Only the platform role may write, and only with the content module's
     * write.
     *
     * The two gates are called here, before the rules run, so an account
     * that holds the ability but is not the platform role gets a 403
     * instead of a validation error it could use to probe the form. The
     * controller calls the same gates again, so every mutating route
     * authorises before it acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The rules a configuration payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $this->registerMenuRules();

        return [
            'nama' => ['required', 'string', 'max:255'],
            'tagline_id' => ['nullable', 'string', 'max:255'],
            'tagline_en' => ['nullable', 'string', 'max:255'],
            'logo_media_id' => [
                'nullable',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'favicon_media_id' => [
                'nullable',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'hero_media_id' => [
                'nullable',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'whatsapp' => ['required', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'sosial.instagram' => ['nullable', 'url', 'max:255'],
            'sosial.facebook' => ['nullable', 'url', 'max:255'],
            'sosial.youtube' => ['nullable', 'url', 'max:255'],
            'sosial.maps' => ['nullable', 'url', 'max:255'],
            // The main menu holds five rows at most, the footer three.
            'menu_utama' => ['array', 'max:5', 'baris_menu_lengkap', 'path_menu_relatif'],
            'menu_footer' => ['array', 'max:3', 'baris_menu_lengkap', 'path_menu_relatif'],
            // Indonesian is the primary language (concept/12-seo-content.md:102).
            'bahasa_default' => [Rule::in(['id'])],
            'toggle_en' => ['boolean'],
            'seo_judul' => ['required', 'string', 'max:255'],
            'seo_deskripsi' => ['required', 'string', 'max:320'],
            'seo_gambar_media_id' => [
                'nullable',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'canonical_dasar' => ['nullable', 'url', 'max:255'],
        ];
    }

    /**
     * Trim the payload and drop the rows that are not menu entries.
     *
     * A blank menu row is not a menu entry: the form offers five rows and
     * only the filled ones are written. A half-filled row is kept, so the
     * rules can refuse it by name.
     */
    protected function prepareForValidation(): void
    {
        $prepared = [];

        foreach (['nama', 'tagline_id', 'tagline_en', 'whatsapp', 'email', 'alamat', 'bahasa_default', 'seo_judul', 'seo_deskripsi', 'canonical_dasar'] as $field) {
            if ($this->has($field)) {
                $prepared[$field] = trim((string) $this->input($field));
            }
        }

        // The social accounts: only the ones that were filled.
        $sosial = [];

        foreach ((array) $this->input('sosial', []) as $network => $url) {
            $url = trim((string) $url);

            if ($url !== '') {
                $sosial[$network] = $url;
            }
        }

        $prepared['sosial'] = $sosial;

        // The menu rows: a blank row is dropped, and a row carries its
        // three fields and nothing else.
        foreach (['menu_utama', 'menu_footer'] as $menu) {
            $rows = [];

            foreach ((array) $this->input($menu, []) as $row) {
                $row = (array) $row;

                $filled = [
                    'label_id' => trim((string) ($row['label_id'] ?? '')),
                    'label_en' => trim((string) ($row['label_en'] ?? '')),
                    'path' => trim((string) ($row['path'] ?? '')),
                ];

                if (implode('', $filled) === '') {
                    continue;
                }

                $rows[] = $filled;
            }

            $prepared[$menu] = $rows;
        }

        // The English toggle is on unless the form clears it: the hidden
        // `0` beside the checkbox posts an explicit `0`, and an absent
        // field is the default, never an accident.
        if (! $this->has('toggle_en')) {
            $prepared['toggle_en'] = '1';
        }

        $this->merge($prepared);
    }

    /**
     * The submitted values, keyed by their dotted setting names.
     *
     * The controller writes these keys and audits the ones that changed,
     * so the audit row and the stored rows speak the same names.
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $tagline = [
            'id' => $this->nullableString($this->input('tagline_id')),
            'en' => $this->nullableString($this->input('tagline_en')),
        ];

        return [
            'identitas.nama' => $this->input('nama'),
            'identitas.tagline' => $tagline['id'] === null && $tagline['en'] === null ? null : $tagline,
            'identitas.logo_media_id' => $this->nullableId($this->input('logo_media_id')),
            'identitas.favicon_media_id' => $this->nullableId($this->input('favicon_media_id')),
            'identitas.hero_media_id' => $this->nullableId($this->input('hero_media_id')),
            'kontak.whatsapp' => $this->input('whatsapp'),
            'kontak.email' => $this->nullableString($this->input('email')),
            'kontak.alamat' => $this->nullableString($this->input('alamat')),
            'kontak.sosial' => (array) $this->input('sosial', []),
            'navigasi.utama' => (array) $this->input('menu_utama', []),
            'navigasi.footer' => (array) $this->input('menu_footer', []),
            'bahasa.default' => $this->input('bahasa_default'),
            'bahasa.toggle_en' => $this->boolean('toggle_en'),
            'seo.judul' => $this->input('seo_judul'),
            'seo.deskripsi' => $this->input('seo_deskripsi'),
            'seo.gambar_media_id' => $this->nullableId($this->input('seo_gambar_media_id')),
            'seo.canonical_dasar' => $this->nullableString($this->input('canonical_dasar')),
        ];
    }

    /**
     * The screen a failed submit returns to.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.site');
    }

    /**
     * Register the two menu rules the framework does not ship.
     *
     * Each one is registered under a stable name, so the failure names its
     * own rule key and its own bilingual line.
     */
    private function registerMenuRules(): void
    {
        ValidatorFacade::extend('baris_menu_lengkap', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            foreach ((array) $value as $row) {
                $row = array_map(fn ($cell): string => trim((string) $cell), (array) $row);
                $filled = array_filter($row, fn (string $cell): bool => $cell !== '');

                // A row is either complete or empty: a label without a path
                // is a dead link, and a path without a label is nameless.
                if (count($filled) !== 0 && count($filled) !== 3) {
                    return false;
                }
            }

            return true;
        });

        ValidatorFacade::extend('path_menu_relatif', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            foreach ((array) $value as $row) {
                $path = trim((string) (((array) $row)['path'] ?? ''));

                // The menu points at the site's own pages.
                if ($path !== '' && ! str_starts_with($path, '/')) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * The Indonesian half of the request's own bilingual copy.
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
     * The English companion of every failed field, keyed by field name.
     *
     * The view renders these beneath the Indonesian lines; resolving them
     * from the stable rule keys means a reworded Indonesian message never
     * drops the English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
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
     * Remember which rules failed, so the view can render the English
     * companion without comparing message strings.
     *
     * @param  array<string, list<string>>  $failureKeys
     */
    protected function flashFailureKeys(array $failureKeys): void
    {
        $this->session()->flash(self::FAILURE_KEYS, $failureKeys);
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->flashFailureKeys($this->failureKeys($validator));

        parent::failedValidation($validator);
    }

    /**
     * The stable keys of the rules that failed, keyed by field.
     *
     * @return array<string, list<string>>
     */
    private function failureKeys(Validator $validator): array
    {
        $keys = [];

        foreach ($validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $keys[$field][] = $this->copyKey($field, $rule);
            }
        }

        return $keys;
    }

    /**
     * The copy key of a failed field.
     *
     * Every rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `Max`), an object rule by its class short
     * name (`In`, `Exists`), a registered rule by the name it was
     * registered under (`BarisMenuLengkap`) — so the key is the field plus
     * that name in snake case, the shape the validator's own message lookup
     * uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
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
