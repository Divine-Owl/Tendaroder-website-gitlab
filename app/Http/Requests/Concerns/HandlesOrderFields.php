<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Role;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The order field rules and their bilingual copy, shared by the two Client
 * forms (concept/pages/booking.md, concept/pages/consultation.md).
 *
 * The booking and the consultation are one queue's two kinds: the same
 * account, the same contact details and the same optional note. Only the
 * fields that differ — the event's own facts against the consultation's topic
 * — stay in each request, exactly as the event form splits its status from the
 * shared fields.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the authorisation needs the signed-in account, and the copy is read from the
 * request's own failures.
 */
trait HandlesOrderFields
{
    /**
     * The shared bilingual copy, keyed by the stable copy key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const ORDER_FIELD_COPY = [
        // The generic string and length failures both forms share.
        'keterangan.string' => ['id' => 'Keterangan tidak valid', 'en' => 'The additional information is not valid'],
        'keterangan.max' => ['id' => 'Keterangan maksimal 2000 karakter', 'en' => 'The additional information may be at most 2000 characters'],
        // The note under the account's details: the email and the phone
        // number are the account's, never the form's.
        'contact' => ['id' => 'Email dan telepon berasal dari akun Anda.', 'en' => 'The email and phone number come from your account.'],
    ];

    /**
     * The copy keys that are validation messages.
     *
     * The shared copy carries the form's own lines as well, and a line is not
     * a message: only the rule keys become the Indonesian half of a failure.
     *
     * @var list<string>
     */
    private const MESSAGE_KEYS = [
        'keterangan.string',
        'keterangan.max',
    ];

    /**
     * The longest additional information the form accepts.
     *
     * The column is a `text`, so the cap is a product rule rather than a
     * database one: it keeps a single field from becoming the whole row.
     */
    private const KETERANGAN_MAX_LENGTH = 2000;

    /**
     * The rules the shared fields must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    protected function orderFieldRules(): array
    {
        return [
            'keterangan' => ['nullable', 'string', 'max:'.self::KETERANGAN_MAX_LENGTH],
        ];
    }

    /**
     * Whether the signed-in account is a Client.
     *
     * The booking and the consultation belong to Client accounts alone: the
     * operational roles are refused with 403, and a Guest never reaches the
     * request at all.
     */
    protected function hasClientAccount(): bool
    {
        return $this->user()?->role() === Role::Client;
    }

    /**
     * The Indonesian half of the shared copy.
     *
     * @return array<string, string>
     */
    protected function orderFieldMessages(): array
    {
        $messages = [];

        foreach (self::MESSAGE_KEYS as $key) {
            $messages[$key] = self::ORDER_FIELD_COPY[$key]['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared order-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withOrderFieldCopy(array $own): array
    {
        return array_merge(self::ORDER_FIELD_COPY, $own);
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * The view renders these beneath the Indonesian lines; resolving them
     * from the stable copy keys means a reworded Indonesian message never
     * drops its English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $copy = static::withOrderFieldCopy(static::COPY);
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
     * The house key is the field plus the rule's own name in snake case — a
     * string rule by its studly name (`Required`, `Max`, `Date`), an object
     * rule by its class short name (`Enum`, `In`).
     *
     * Two shapes differ from the house's, and the payload forces both: a rule
     * on one item of an array is keyed by the array itself, because the index
     * changes with the payload and the copy key must not; and a closure rule
     * has no class name to key the copy by, so it is keyed by the field it
     * guards.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        $root = Str::before($field, '.');

        if ($rule instanceof Closure) {
            return $root;
        }

        return $root.'.'.Str::snake(class_basename($rule));
    }
}
