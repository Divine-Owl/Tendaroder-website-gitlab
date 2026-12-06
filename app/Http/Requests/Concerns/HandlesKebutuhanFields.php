<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The need field rules and their bilingual copy, shared by the two need
 * screens.
 *
 * The add form and the edit form validate the same three fields and read the
 * result the same way — a need carries no status — so the whole field half
 * lives here and each request states only its own redirect and session key.
 * Keeping the shared half here means a field reworded for one screen can never
 * drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the copy is read from the request's own failures.
 */
trait HandlesKebutuhanFields
{
    /**
     * The bilingual copy of every need-field failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const KEBUTUHAN_FIELD_COPY = [
        'nama_kebutuhan.required' => ['id' => 'Nama kebutuhan wajib diisi', 'en' => 'The need name is required'],
        'nama_kebutuhan.string' => ['id' => 'Nama kebutuhan tidak valid', 'en' => 'The need name is not valid'],
        'nama_kebutuhan.max' => ['id' => 'Nama kebutuhan maksimal 255 karakter', 'en' => 'The need name may be at most 255 characters'],
        'jumlah.required' => ['id' => 'Jumlah wajib diisi', 'en' => 'The quantity is required'],
        'jumlah.integer' => ['id' => 'Jumlah harus berupa bilangan bulat', 'en' => 'The quantity must be a whole number'],
        'jumlah.min' => ['id' => 'Jumlah minimal 1', 'en' => 'The quantity must be at least 1'],
        'jumlah.max' => ['id' => 'Jumlah maksimal 4.294.967.295', 'en' => 'The quantity may be at most 4,294,967,295'],
        'harga.required' => ['id' => 'Harga wajib diisi', 'en' => 'The price is required'],
        'harga.integer' => ['id' => 'Harga harus berupa angka rupiah bulat', 'en' => 'The price must be a whole rupiah amount'],
        'harga.min' => ['id' => 'Harga tidak boleh negatif', 'en' => 'The price may not be negative'],
    ];

    /**
     * The rules the need fields must satisfy.
     *
     * `jumlah` is a positive integer (`min:1`): the unsigned column would
     * happily store a zero, and a need of "0 chairs" is not a need. It is also
     * capped at the unsigned column's own maximum, so a crafted payload above
     * it fails validation instead of failing at MariaDB as a 500. `harga` is
     * a whole-rupiah integer (`min:0`): a donated item is legitimate at zero,
     * but a decimal or a negative is not a price.
     *
     * @return array<string, list<mixed>>
     */
    protected function kebutuhanFieldRules(): array
    {
        return [
            // The name column is `varchar(255)`: an over-length value is
            // refused here, never at the database as a 500.
            'nama_kebutuhan' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'harga' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * The Indonesian half of the shared need-field copy.
     *
     * @return array<string, string>
     */
    protected function kebutuhanFieldMessages(): array
    {
        $messages = [];

        foreach (self::KEBUTUHAN_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared need-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withKebutuhanFieldCopy(array $own): array
    {
        return array_merge(self::KEBUTUHAN_FIELD_COPY, $own);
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
        $copy = static::withKebutuhanFieldCopy(static::COPY);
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
     * Every need rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `Integer`, `Min`, `Max`), an object rule by its
     * class short name — so the key is the field plus that name in snake case,
     * the shape the validator's own message lookup uses. None of the need
     * rules is a closure, so no attribute ever needs a special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
