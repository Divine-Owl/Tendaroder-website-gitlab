<?php

namespace App\Http\Requests\Content;

use App\Content\ContentType;
use App\Enums\Module;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Rule;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The edit form's payload.
 *
 * The rules are the row's own — the same fields the propose form carries. Only
 * the slug's uniqueness differs: the row being edited keeps its own slug, and
 * the rule the request carries (this request can read the route's type and
 * the row's id) so the edit may not re-freeze the row on top of the edit.
 *
 * The governed columns are never part of the rules, so the edit never frees a
 * published row: editing an approved row re-proposes it at `menunggu` (the
 * server decides the status, not the payload).
 */
class UpdateContentRequest extends FormRequest
{
    /**
     * The session key the form's own failures carry, so the form renders the
     * English companion of a failure (the rule key, not the wording).
     */
    public const FAILURE_KEYS = 'content_update_failure_keys';

    /**
     * The bilingual copy of the rules that fail, keyed by the rule name: the
     * `{field}` placeholder holds the name of the field the rule names.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const RULES = [
        'required' => ['id' => 'Kolom {field} wajib diisi.', 'en' => 'The {field} is required.'],
        'string' => ['id' => 'Kolom {field} tidak valid.', 'en' => 'The {field} is not valid.'],
        'alpha_dash' => ['id' => 'Kolom {field} hanya boleh huruf, angka, strip dan garis bawah.', 'en' => 'The {field} may only hold letters, numbers, dashes and underscores.'],
        'in' => ['id' => 'Kolom {field} harus satu dari nilai yang didukung.', 'en' => 'The {field} must be one of the supported values.'],
        'unique' => ['id' => 'Kolom {field} sudah dipakai.', 'en' => 'The {field} is already taken.'],
        'exists' => ['id' => 'Kolom {field} dipilih dari data yang tercatat.', 'en' => 'The {field} must be a recorded value.'],
        'integer' => ['id' => 'Kolom {field} harus angka.', 'en' => 'The {field} must be an integer.'],
        'min' => ['id' => 'Kolom {field} minimal :min.', 'en' => 'The {field} must be at least the minimum.'],
        'max' => ['id' => 'Kolom {field} maksimal :max karakter.', 'en' => 'The {field} may be at most the maximum.'],
        'date' => ['id' => 'Kolom {field} harus berupa tanggal.', 'en' => 'The {field} must be a date.'],
        'after_or_equal' => ['id' => 'Kolom {field} harus sesudah :date.', 'en' => 'The {field} must be after the start date.'],
        'array' => ['id' => 'Kolom {field} tidak valid.', 'en' => 'The {field} must be a valid list.'],
        'file' => ['id' => 'Kolom {field} harus berupa berkas.', 'en' => 'The {field} must be a file.'],
        'image' => ['id' => 'Kolom {field} harus berupa gambar.', 'en' => 'The {field} must be an image.'],
        'mimes' => ['id' => 'Format gambar harus JPG atau WebP (PNG tidak didukung).', 'en' => 'Image format must be JPG or WebP (PNG is not supported).'],
    ];

    /**
     * The fields and the rules the row carries.
     *
     * The rules are the map's own (the row carries the fields the map names);
     * the slug of the Konten_Situs rows must stay unique within the type's
     * family — that uniqueness needs the `where` clause and the ignore the
     * map cannot carry, so the request carries them.
     */
    public function rules(): array
    {
        $type = $this->route('type');
        $rules = [];

        foreach (ContentType::fields($type) as $field => $config) {
            $rules[$field] = $config['rules'];
        }

        // The type-specific constraints the map carries without the where.
        if (in_array($type, ['area', 'article'], true)) {
            $rules['slug'] = [
                'required', 'string', 'alpha_dash', 'max:255',
                Rule::unique('konten_situs', 'slug')->where('jenis', ContentType::jenis($type))->ignore($this->route('id'), 'id'),
            ];
        }

        if ($type === 'gallery') {
            $rules['photos'] = ['nullable', 'array', 'max:20'];
            $rules['photos.*'] = ['file', 'image', 'mimes:jpg,jpeg,webp', 'max:5120'];
            $rules['remove_frame_ids'] = ['nullable', 'array'];
            $rules['remove_frame_ids.*'] = ['integer', 'exists:gallery_album_media,id'];
            $rules['frame_orders'] = ['nullable', 'array'];
            $rules['frame_orders.*'] = ['integer', 'min:0'];
        }

        return $rules;
    }

    /**
     * Only a writer may edit.
     *
     * The write module's gate and the ability the gate carries — on the
     * route, so the payload never decides who it is.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The bilingual copy of every failure, keyed by the rule the bag carries.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach (self::ruleCopy($this->route('type')) as $field => $fieldRules) {
            foreach ($fieldRules as $rule) {
                $ruleName = self::ruleName($rule);

                if ($ruleName !== null && isset(self::RULES[$ruleName]['id'])) {
                    $messages[$field.'.'.$ruleName] = str_replace('{field}', $field, self::RULES[$ruleName]['id']);
                }
            }
        }

        return $messages;
    }

    /**
     * The English companion of every failed field, keyed by the field name.
     *
     * The form renders these beneath the Indonesian lines; resolving them from
     * the stable rule keys means a reworded Indonesian message never drops its
     * English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $english = [];

        foreach ($failureKeys as $field => $keys) {
            foreach ($keys as $key) {
                $rule = Str::after($key, '.');

                $line = self::RULES[$rule]['en'] ?? null;

                if ($line !== null) {
                    $english[$field][] = str_replace('{field}', $field, $line);
                }
            }
        }

        return $english;
    }

    /**
     * Remember which rules failed, so the view renders the English companion.
     *
     * @throws ValidationException
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        $this->flashFailureKeys($this->failureKeys($validator));

        parent::failedValidation($validator);
    }

    /**
     * The stable keys of the rules that failed, keyed by the field name.
     *
     * @return array<string, list<string>>
     */
    protected function failureKeys(ValidatorContract $validator): array
    {
        $keys = [];

        foreach ($validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $keys[$field][] = self::ruleName($rule);
            }
        }

        return $keys;
    }

    /**
     * The keys flash the session: the form reads the English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     */
    private function flashFailureKeys(array $failureKeys): void
    {
        $this->session()->flash(static::FAILURE_KEYS, $failureKeys);
    }

    /**
     * The field's rules, keyed by the field name: the map's rules (the row
     * carries the fields the map names) with the type's own extras.
     *
     * @param  string|null  $type
     * @return array<string, array<int|string, mixed>>
     */
    private static function ruleCopy(string $type): array
    {
        $rules = [];

        foreach (ContentType::fields($type) as $field => $config) {
            $rules[$field] = $config['rules'];
        }

        if (in_array($type, ['area', 'article'], true)) {
            unset($rules['slug']);
        }

        return $rules;
    }

    /**
     * The rule name a failed rule reports.
     *
     * A string rule by its name (`required`, `string`, `max`), an object rule
     * (the rules the specification declares) by its class name (`AlphaDash`,
     * `Min`), so the key stays the rule the report names — the form never
     * compares a message string.
     */
    private static function ruleName(mixed $rule): ?string
    {
        if (is_string($rule)) {
            $rule = Str::before($rule, ':');

            if ($rule === '') {
                return null;
            }

            return Str::snake($rule);
        }

        return Str::snake(class_basename($rule));
    }
}
