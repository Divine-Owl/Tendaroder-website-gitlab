<?php

namespace App\Http\Requests\Order;

use App\Enums\Module;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The order-rejection reason (concept/pages/inquiry-management.md:56).
 *
 * The rejection reason is required, non-empty and bounded: a reason that fits
 * in the column, not a novel. The gate is the same write-module the controller
 * checks, so a read-only account cannot probe the form to confirm an order id.
 */
class RejectOrderRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, so a rejected submit on another order does
     * not overwrite the failure of this one. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'reject_order_failure_keys';

    /**
     * The bilingual copy of the failure messages, keyed by the stable rule key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'alasan_penolakan.required' => [
            'id' => 'Alasan penolakan wajib diisi',
            'en' => 'The rejection reason is required',
        ],
        'alasan_penolakan.min' => [
            'id' => 'Alasan penolakan minimal 3 karakter',
            'en' => 'The rejection reason must be at least 3 characters',
        ],
        'alasan_penolakan.max' => [
            'id' => 'Alasan penolakan maksimal 500 karakter',
            'en' => 'The rejection reason may be at most 500 characters',
        ],
    ];

    /**
     * Only an account that may write the event module may reject an order.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets 403 instead of a validation error it could use to probe the form —
     * the POST route fails closed without a second check in the controller.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Event);

        return true;
    }

    /**
     * The rules a rejection payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'alasan_penolakan' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * The Indonesian half of the bilingual copy.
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
     * drops its English companion.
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
     * The stable keys of the rules that failed, keyed by field.
     *
     * Remembered so the view can render the English companion without
     * comparing message strings.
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
     * Remembering the keys before the parent throws means the redirect back
     * to the order detail carries the failure in the session, and the view
     * can resolve the English companion from the stable keys.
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
     * studly name (`Required`, `Min`, `Max`), an object rule by its class
     * short name (`Exists`, `In`) — so the key is the field plus that name in
     * snake case, the shape the validator's own message lookup uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }

    /**
     * Return to the order detail after a failed submit.
     */
    protected function getRedirectUrl(): string
    {
        return route('inquiries.show', $this->route('order'));
    }
}
