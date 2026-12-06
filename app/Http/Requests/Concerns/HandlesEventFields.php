<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Role;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The event field rules and their bilingual copy, shared by the two event
 * screens.
 *
 * The add form and the edit form validate the same fields and read the result
 * the same way; only the status rule differs — a creation is always planned
 * and an edit must follow the workflow — so the status stays in each request.
 * Keeping the shared half here means a field reworded for one screen can never
 * drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the client rule needs the database and the copy is read from the request's
 * own failures.
 */
trait HandlesEventFields
{
    /**
     * The bilingual copy of every shared event-field failure, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const EVENT_FIELD_COPY = [
        'nama_event.required' => ['id' => 'Nama event wajib diisi', 'en' => 'The event name is required'],
        'nama_event.string' => ['id' => 'Nama event tidak valid', 'en' => 'The event name is not valid'],
        'nama_event.max' => ['id' => 'Nama event maksimal 255 karakter', 'en' => 'The event name may be at most 255 characters'],
        'tanggal_event.required' => ['id' => 'Tanggal event wajib diisi', 'en' => 'The event date is required'],
        'tanggal_event.date' => ['id' => 'Tanggal event harus berupa tanggal yang valid', 'en' => 'The event date must be a valid date'],
        'lokasi.required' => ['id' => 'Lokasi wajib diisi', 'en' => 'The location is required'],
        'lokasi.string' => ['id' => 'Lokasi tidak valid', 'en' => 'The location is not valid'],
        'lokasi.max' => ['id' => 'Lokasi maksimal 255 karakter', 'en' => 'The location may be at most 255 characters'],
        'alamat.string' => ['id' => 'Alamat tidak valid', 'en' => 'The address is not valid'],
        'alamat.max' => ['id' => 'Alamat maksimal 255 karakter', 'en' => 'The address may be at most 255 characters'],
        'jam_mulai.date_format' => ['id' => 'Jam mulai harus berformat HH:MM', 'en' => 'The start time must use the HH:MM format'],
        'deskripsi.string' => ['id' => 'Deskripsi tidak valid', 'en' => 'The description is not valid'],
        'deskripsi.max' => ['id' => 'Deskripsi maksimal 5000 karakter', 'en' => 'The description may be at most 5000 characters'],
        'client_id.integer' => ['id' => 'Pelanggan terkait tidak valid', 'en' => 'The linked client is not valid'],
        'client_id.exists' => ['id' => 'Pelanggan terkait harus berupa akun Client', 'en' => 'The linked client must be a Client account'],
    ];

    /**
     * The longest description the form accepts.
     *
     * The column is a `text`, so the cap is a product rule rather than a
     * database one: it keeps a single field from becoming the whole row.
     */
    private const DESCRIPTION_MAX_LENGTH = 5000;

    /**
     * The rules the shared event fields must satisfy.
     *
     * The status rule is not here: creation always plans the event and an
     * edit must follow the workflow, so each request states its own.
     *
     * @return array<string, list<mixed>>
     */
    protected function eventFieldRules(): array
    {
        return [
            // The name and location columns are `varchar(255)`: an
            // over-length value is refused here, never at the database as a
            // 500.
            'nama_event' => ['required', 'string', 'max:255'],
            'tanggal_event' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:255'],
            // The venue's exact address, and the start time (HH:MM). Both are
            // optional: an event whose venue or time is not locked yet keeps
            // the brief it always had.
            'alamat' => ['nullable', 'string', 'max:255'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'deskripsi' => ['nullable', 'string', 'max:'.self::DESCRIPTION_MAX_LENGTH],
            // Only a Client account may be linked, so a crafted `client_id`
            // pointing at a Manager, an Owner, a Staff account or the Web
            // Manager is refused before it reaches the column.
            'client_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('peran', Role::Client->value),
            ],
        ];
    }

    /**
     * The Indonesian half of the shared event-field copy.
     *
     * @return array<string, string>
     */
    protected function eventFieldMessages(): array
    {
        $messages = [];

        foreach (self::EVENT_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared event-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withEventFieldCopy(array $own): array
    {
        return array_merge(self::EVENT_FIELD_COPY, $own);
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * The view renders these beneath the Indonesian lines; resolving them
     * from the stable rule keys means a reworded Indonesian message never
     * drops its English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $copy = static::withEventFieldCopy(static::COPY);
        $english = [];

        foreach ($failureKeys as $field => $keys) {
            foreach ($keys as $key) {
                if (isset($copy[$key]['en'])) {
                    $english[$field][] = $copy[$key]['en'];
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
     * Every event rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `Max`, `Date`), an object rule by its class
     * short name (`Exists`, `In`) — so the key is the field plus that name in
     * snake case, the shape the validator's own message lookup uses. None of
     * the event rules is a closure, so no attribute ever needs a special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
