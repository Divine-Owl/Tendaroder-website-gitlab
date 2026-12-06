<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The expenditure field rules and their bilingual copy, shared by the two
 * expenditure screens.
 *
 * The record screen and the edit screen validate the same three fields and
 * read the result the same way — an expenditure carries no status of its own
 * — so the whole field half lives here and each request states only its own
 * redirect and session key. Keeping the shared half here means a field
 * reworded for one screen can never drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the copy is read from the request's own failures.
 */
trait HandlesPengeluaranFields
{
    /**
     * The bilingual copy of every expenditure-field failure, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const PENGELUARAN_FIELD_COPY = [
        'tanggal_pengeluaran.required' => ['id' => 'Tanggal pengeluaran wajib diisi', 'en' => 'The expenditure date is required'],
        'tanggal_pengeluaran.date' => ['id' => 'Tanggal pengeluaran tidak valid', 'en' => 'The expenditure date is not a valid date'],
        'tanggal_pengeluaran.before_or_equal' => ['id' => 'Tanggal pengeluaran tidak boleh di masa depan', 'en' => 'The expenditure date may not be in the future'],
        'jumlah.required' => ['id' => 'Jumlah wajib diisi', 'en' => 'The amount is required'],
        'jumlah.integer' => ['id' => 'Jumlah harus berupa angka rupiah bulat', 'en' => 'The amount must be a whole rupiah amount'],
        'jumlah.min' => ['id' => 'Jumlah tidak boleh negatif', 'en' => 'The amount may not be negative'],
        'keterangan.string' => ['id' => 'Keterangan tidak valid', 'en' => 'The notes are not valid'],
        'keterangan.max' => ['id' => 'Keterangan maksimal 1.000 karakter', 'en' => 'The notes may be at most 1,000 characters'],
    ];

    /**
     * The rules the expenditure fields must satisfy.
     *
     * The date may not be in the future: the ledger records what was spent,
     * not what is planned. The amount is a whole-rupiah integer (`min:0`): a
     * donated item is legitimate at zero, but a decimal or a negative is not
     * a rupiah amount.
     *
     * @return array<string, list<mixed>>
     */
    protected function pengeluaranFieldRules(): array
    {
        return [
            'tanggal_pengeluaran' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * The Indonesian half of the shared expenditure-field copy.
     *
     * @return array<string, string>
     */
    protected function pengeluaranFieldMessages(): array
    {
        $messages = [];

        foreach (self::PENGELUARAN_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared expenditure-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withPengeluaranFieldCopy(array $own): array
    {
        return array_merge(self::PENGELUARAN_FIELD_COPY, $own);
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
        $copy = static::withPengeluaranFieldCopy(static::COPY);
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
     * Every expenditure rule reports itself by its rule name — a string rule
     * by its studly name (`Required`, `Integer`, `Min`, `Max`,
     * `BeforeOrEqual`), an object rule by its class short name — so the key is
     * the field plus that name in snake case, the shape the validator's own
     * message lookup uses. None of the expenditure rules is a closure, so no
     * attribute ever needs a special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
