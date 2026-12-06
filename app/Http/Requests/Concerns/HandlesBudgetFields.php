<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The budget field rules and their bilingual copy, shared by the two budget
 * screens.
 *
 * The add form and the edit form validate the same five fields and read the
 * result the same way — a budget line's status is forced by the server, not
 * by the payload — so the whole field half lives here and each request states
 * only its own redirect and session key. Keeping the shared half here means a
 * field reworded for one screen can never drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the event rule needs the database and the copy is read from the request's
 * own failures.
 */
trait HandlesBudgetFields
{
    /**
     * The bilingual copy of every budget-field failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const BUDGET_FIELD_COPY = [
        'event_id.required' => ['id' => 'Event wajib dipilih', 'en' => 'The event is required'],
        'event_id.integer' => ['id' => 'Event tidak valid', 'en' => 'The event is not valid'],
        'event_id.exists' => ['id' => 'Event tidak ditemukan', 'en' => 'The event was not found'],
        'nama_anggaran.required' => ['id' => 'Nama anggaran wajib diisi', 'en' => 'The budget name is required'],
        'nama_anggaran.max' => ['id' => 'Nama anggaran maksimal 255 karakter', 'en' => 'The budget name may be at most 255 characters'],
        'kategori_biaya.required' => ['id' => 'Kategori biaya wajib diisi', 'en' => 'The cost category is required'],
        'kategori_biaya.max' => ['id' => 'Kategori biaya maksimal 255 karakter', 'en' => 'The cost category may be at most 255 characters'],
        'anggaran.required' => ['id' => 'Jumlah anggaran wajib diisi', 'en' => 'The budget amount is required'],
        'anggaran.integer' => ['id' => 'Jumlah anggaran harus berupa angka rupiah bulat', 'en' => 'The budget amount must be a whole rupiah amount'],
        'anggaran.min' => ['id' => 'Jumlah anggaran tidak boleh negatif', 'en' => 'The budget amount may not be negative'],
        'keterangan.max' => ['id' => 'Keterangan maksimal 1.000 karakter', 'en' => 'The notes may be at most 1,000 characters'],
    ];

    /**
     * The rules the budget fields must satisfy.
     *
     * `anggaran` is a whole-rupiah integer (`min:0`): a sponsored line costs
     * nothing, so zero is legitimate, but a decimal or a negative is not a
     * rupiah amount. The two name columns are `varchar(255)`, so an
     * over-length value is refused here, never at the database as a 500.
     *
     * @return array<string, list<mixed>>
     */
    protected function budgetFieldRules(): array
    {
        return [
            // The plain `exists` rule reads the table directly and would
            // accept a soft-deleted event, whose day the visitor could never
            // open.
            'event_id' => [
                'required',
                'integer',
                Rule::exists('events', 'id')->whereNull('deleted_at'),
            ],
            'nama_anggaran' => ['required', 'string', 'max:255'],
            'kategori_biaya' => ['required', 'string', 'max:255'],
            // Whole rupiah, non-negative: a sponsored line at zero is
            // legitimate.
            'anggaran' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * The Indonesian half of the shared budget-field copy.
     *
     * @return array<string, string>
     */
    protected function budgetFieldMessages(): array
    {
        $messages = [];

        foreach (self::BUDGET_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared budget-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withBudgetFieldCopy(array $own): array
    {
        return array_merge(self::BUDGET_FIELD_COPY, $own);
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
        $copy = static::withBudgetFieldCopy(static::COPY);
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
     * Every budget rule reports itself by its rule name — a string rule by
     * its studly name (`Required`, `Integer`, `Min`, `Max`), an object rule
     * by its class short name (`Exists`) — so the key is the field plus that
     * name in snake case, the shape the validator's own message lookup uses.
     * None of the budget rules is a closure, so no attribute ever needs a
     * special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
