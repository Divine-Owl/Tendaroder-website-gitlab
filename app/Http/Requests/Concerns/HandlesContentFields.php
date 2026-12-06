<?php

namespace App\Http\Requests\Concerns;

use App\Enums\JenisArtikel;
use App\Enums\KontenJenis;
use App\Models\KontenSitus;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The content field rules and the bilingual copy shape, shared by the two
 * content screens (concept/pages/web-manager.md:104-117).
 *
 * The create form and the edit form validate the same fields and read the
 * result the same way; only the slug's uniqueness differs — the row being
 * edited keeps its own slug — so that one difference stays in the rule
 * itself, where the row is known.
 *
 * The three rules the specification names and the framework does not ship
 * — a title without a phone number, a title that is not all caps, a parent
 * that is not a descendant, a second case study of one event — are
 * registered here under stable names, so each failure names its own rule
 * and its own bilingual line.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the rules need the row being edited and the copy is read from the
 * request's own failures.
 */
trait HandlesContentFields
{
    /**
     * The bilingual copy of every content failure, keyed by the stable rule
     * key. The Indonesian line is the one the validator shows; the English
     * line is the companion rendered beneath it.
     *
     * The key is the field plus the rule's own name. Two of the rules name
     * themselves after the condition they carry: `required_if` and
     * `prohibited_if` are stringable objects that answer `required` and
     * `prohibited`, so those two are keyed by the name the validator
     * reports.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'jenis.required' => ['id' => 'Jenis wajib diisi', 'en' => 'The kind is required'],
        'jenis.enum' => ['id' => 'Jenis harus salah satu dari Area Layanan atau Artikel', 'en' => 'The kind must be either a service area or an article'],
        'slug.required' => ['id' => 'Slug wajib diisi', 'en' => 'The slug is required'],
        'slug.alpha_dash' => ['id' => 'Slug hanya boleh berisi huruf, angka, dan tanda hubung', 'en' => 'The slug may hold letters, numbers and dashes only'],
        'slug.max' => ['id' => 'Slug maksimal 255 karakter', 'en' => 'The slug may be at most 255 characters'],
        'slug.unique' => ['id' => 'Slug sudah dipakai pada jenis konten ini', 'en' => 'The slug is already taken for this kind of content'],
        'judul.required' => ['id' => 'Judul wajib diisi', 'en' => 'The title is required'],
        'judul.string' => ['id' => 'Judul tidak valid', 'en' => 'The title is not valid'],
        'judul.max' => ['id' => 'Judul maksimal 255 karakter', 'en' => 'The title may be at most 255 characters'],
        'judul.tanpa_nomor_telepon' => ['id' => 'Judul tidak boleh memuat nomor telepon', 'en' => 'The title may not carry a phone number'],
        'judul.tanpa_kapital_penuh' => ['id' => 'Judul tidak boleh ditulis dengan huruf kapital semua', 'en' => 'The title may not be written in all caps'],
        'ringkasan.required' => ['id' => 'Ringkasan wajib diisi', 'en' => 'The summary is required'],
        'ringkasan.string' => ['id' => 'Ringkasan tidak valid', 'en' => 'The summary is not valid'],
        'ringkasan.max' => ['id' => 'Ringkasan maksimal 1000 karakter', 'en' => 'The summary may be at most 1000 characters'],
        'isi.required' => ['id' => 'Isi wajib diisi', 'en' => 'The body is required'],
        'isi.string' => ['id' => 'Isi tidak valid', 'en' => 'The body is not valid'],
        'isi.max' => ['id' => 'Isi maksimal 100000 karakter', 'en' => 'The body may be at most 100000 characters'],
        'jenis_artikel.enum' => ['id' => 'Jenis artikel harus salah satu dari Studi Kasus, Panduan, atau Promo', 'en' => 'The article type must be a case study, a guide or a promo'],
        'jenis_artikel.required' => ['id' => 'Jenis artikel wajib diisi', 'en' => 'The article type is required'],
        'jenis_artikel.prohibited' => ['id' => 'Jenis artikel tidak boleh diisi pada halaman area', 'en' => 'The article type may not be set on an area page'],
        'event_id.exists' => ['id' => 'Event terkait harus berupa event yang tercatat', 'en' => 'The linked event must be a recorded event'],
        'event_id.required' => ['id' => 'Event terkait wajib diisi untuk studi kasus', 'en' => 'The linked event is required for a case study'],
        'event_id.prohibited' => ['id' => 'Event terkait hanya boleh diisi pada studi kasus', 'en' => 'The linked event may only be set on a case study'],
        'event_id.satu_studi_kasus_per_event' => ['id' => 'Event ini sudah punya studi kasus', 'en' => 'This event already has a case study'],
        'parent_id.exists' => ['id' => 'Halaman induk harus berupa halaman area yang ada', 'en' => 'The parent page must be an existing area page'],
        'parent_id.prohibited' => ['id' => 'Halaman induk hanya boleh diisi pada halaman area', 'en' => 'The parent page may only be set on an area page'],
        'parent_id.tanpa_siklus' => ['id' => 'Halaman induk tidak boleh menunjuk dirinya sendiri atau keturunannya', 'en' => 'The parent page may not point at itself or at one of its descendants'],
        'media_id.exists' => ['id' => 'Gambar utama harus berasal dari Pustaka Media', 'en' => 'The hero image must come from the Media Library'],
        'meta_title.string' => ['id' => 'Meta title tidak valid', 'en' => 'The meta title is not valid'],
        'meta_title.max' => ['id' => 'Meta title maksimal 255 karakter', 'en' => 'The meta title may be at most 255 characters'],
        'meta_description.string' => ['id' => 'Meta description tidak valid', 'en' => 'The meta description is not valid'],
        'meta_description.max' => ['id' => 'Meta description maksimal 320 karakter', 'en' => 'The meta description may be at most 320 characters'],
        'judul_en.string' => ['id' => 'Judul bahasa Inggris tidak valid', 'en' => 'The English title is not valid'],
        'judul_en.max' => ['id' => 'Judul bahasa Inggris maksimal 255 karakter', 'en' => 'The English title may be at most 255 characters'],
        'ringkasan_en.string' => ['id' => 'Ringkasan bahasa Inggris tidak valid', 'en' => 'The English summary is not valid'],
        'ringkasan_en.max' => ['id' => 'Ringkasan bahasa Inggris maksimal 1000 karakter', 'en' => 'The English summary may be at most 1000 characters'],
        'isi_en.string' => ['id' => 'Isi bahasa Inggris tidak valid', 'en' => 'The English body is not valid'],
        'isi_en.max' => ['id' => 'Isi bahasa Inggris maksimal 100000 karakter', 'en' => 'The English body may be at most 100000 characters'],
        'meta_title_en.string' => ['id' => 'Meta title bahasa Inggris tidak valid', 'en' => 'The English meta title is not valid'],
        'meta_title_en.max' => ['id' => 'Meta title bahasa Inggris maksimal 255 karakter', 'en' => 'The English meta title may be at most 255 characters'],
        'meta_description_en.string' => ['id' => 'Meta description bahasa Inggris tidak valid', 'en' => 'The English meta description is not valid'],
        'meta_description_en.max' => ['id' => 'Meta description bahasa Inggris maksimal 320 karakter', 'en' => 'The English meta description may be at most 320 characters'],
    ];

    /**
     * The rules a content payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $this->registerContentRules();

        $jenis = $this->input('jenis');
        $rowId = $this->contentRow()?->id ?? 0;

        return [
            'jenis' => ['required', Rule::enum(KontenJenis::class)],
            'slug' => [
                'required',
                'alpha_dash',
                'max:255',
                // The slug is unique per kind, because the slug tails two
                // URL families: /areas/{slug} and /blog/{slug}
                // (concept/09-data-model.md:110). The row being edited
                // keeps its own slug.
                Rule::unique('konten_situs', 'slug')
                    ->where('jenis', $jenis)
                    ->ignore($this->contentRow()?->id),
            ],
            'judul' => [
                'required',
                'string',
                'max:255',
                // The specification forbids a phone number and an all-caps
                // title in a published page (concept/12-seo-content.md:170-189).
                'tanpa_nomor_telepon',
                'tanpa_kapital_penuh',
            ],
            'ringkasan' => ['required', 'string', 'max:1000'],
            'isi' => ['required', 'string', 'max:100000'],
            'jenis_artikel' => [
                Rule::enum(JenisArtikel::class),
                Rule::requiredIf(fn (): bool => $this->input('jenis') === KontenJenis::Artikel->value),
                Rule::prohibitedIf(fn (): bool => $this->input('jenis') === KontenJenis::Area->value),
            ],
            'event_id' => [
                'nullable',
                Rule::exists('events', 'id')->whereNull('deleted_at'),
                Rule::requiredIf(fn (): bool => $this->input('jenis_artikel') === JenisArtikel::StudiKasus->value),
                Rule::prohibitedIf(fn (): bool => $this->input('jenis_artikel') !== JenisArtikel::StudiKasus->value),
                'satu_studi_kasus_per_event:'.$rowId,
            ],
            'parent_id' => [
                'nullable',
                Rule::exists('konten_situs', 'id')->where('jenis', KontenJenis::Area->value),
                Rule::prohibitedIf(fn (): bool => $this->input('jenis') !== KontenJenis::Area->value),
                'tanpa_siklus:'.$rowId,
            ],
            'media_id' => [
                'nullable',
                Rule::exists('media', 'id')->whereNull('deleted_at'),
            ],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'judul_en' => ['nullable', 'string', 'max:255'],
            'ringkasan_en' => ['nullable', 'string', 'max:1000'],
            'isi_en' => ['nullable', 'string', 'max:100000'],
            'meta_title_en' => ['nullable', 'string', 'max:255'],
            'meta_description_en' => ['nullable', 'string', 'max:320'],
        ];
    }

    /**
     * Normalise the slug before the rules run.
     *
     * The slug is the public URL's tail, so it is written in one shape: a
     * typed "Jakarta Selatan" becomes "jakarta-selatan" and a slug is never
     * refused for a space the author never meant.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge(['slug' => Str::slug((string) $this->input('slug'))]);
        }
    }

    /**
     * The row being edited, or null when the form creates one.
     */
    protected function contentRow(): ?KontenSitus
    {
        $konten = $this->route('konten');

        return $konten instanceof KontenSitus ? $konten : null;
    }

    /**
     * Register the rules the framework does not ship.
     *
     * Each one is registered under a stable name, so the failure names its
     * own rule key and its own bilingual line — a closure would report
     * every custom rule as one and the copy could not tell them apart.
     */
    private function registerContentRules(): void
    {
        Validator::extend('tanpa_nomor_telepon', function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool {
            // A run of eight digits or more is a phone number, whatever
            // separates its digits.
            return ! preg_match('/(?:\d[\s\-().]*){8,}/', (string) $value);
        });

        Validator::extend('tanpa_kapital_penuh', function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool {
            $value = (string) $value;

            // A title without letters is not an all-caps title: a year, a
            // number or a symbol cannot be written in capitals.
            if (preg_match('/\p{L}/u', $value) !== 1) {
                return true;
            }

            // The title has letters, so it is all caps when none of them is
            // a lowercase one.
            return preg_match('/\p{Ll}/u', $value) === 1;
        });

        Validator::extend('satu_studi_kasus_per_event', function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool {
            $rowId = (int) ($parameters[0] ?? 0);

            if ($value === null || $value === '') {
                return true;
            }

            // One case study per event (concept/12-seo-content.md:81-82).
            // The row being edited is ignored, so a case study may keep its
            // own event.
            return ! KontenSitus::query()
                ->where('jenis', KontenJenis::Artikel->value)
                ->where('jenis_artikel', JenisArtikel::StudiKasus->value)
                ->where('event_id', $value)
                ->when($rowId > 0, fn ($query) => $query->where('id', '!=', $rowId))
                ->exists();
        });

        Validator::extend('tanpa_siklus', function (string $attribute, mixed $value, array $parameters, ValidatorContract $validator): bool {
            $rowId = (int) ($parameters[0] ?? 0);

            if ($rowId === 0 || $value === null || $value === '') {
                return true;
            }

            // Walk the parent's chain up: a row may not hang under itself,
            // and it may not hang under one of its own descendants either.
            $parentId = (int) $value;
            $seen = [];

            while ($parentId > 0 && ! isset($seen[$parentId])) {
                if ($parentId === $rowId) {
                    return false;
                }

                $seen[$parentId] = true;
                $parentId = (int) (KontenSitus::query()->where('id', $parentId)->value('parent_id') ?? 0);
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

        foreach (static::COPY as $key => $copy) {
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
                if (isset(static::COPY[$key]['en'])) {
                    $english[$field][] = static::COPY[$key]['en'];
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
        $this->session()->flash(static::FAILURE_KEYS, $failureKeys);
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws ValidationException
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        $this->flashFailureKeys($this->failureKeys($validator));

        parent::failedValidation($validator);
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
                $keys[$field][] = $this->copyKey($field, $rule);
            }
        }

        return $keys;
    }

    /**
     * The copy key of a failed field.
     *
     * Every content rule reports itself by its rule name — a string rule by
     * its studly name (`Required`, `Max`), an object rule by its class
     * short name (`Enum`, `Exists`), a registered rule by the name it was
     * registered under (`TanpaNomorTelepon`) — so the key is the field plus
     * that name in snake case, the shape the validator's own message lookup
     * uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
