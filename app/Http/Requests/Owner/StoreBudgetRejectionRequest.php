<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The Owner's rejection of a budget line.
 *
 * The reason is required: concept/07-budgeting.md:60 says the line is
 * "kembali dengan alasan" — a reason must travel with the refusal, and the
 * Owner must not be able to skip it. Amendment A3 to concept/pages/owner-
 * approvals.md:15 scopes the optional-reason rule to the vendor queue alone.
 *
 * The copy lives in this request's own map: the reason field name
 * (`catatan_penolakan`) differs from the vendor queue's (`alasan_penolakan`),
 * so no shared trait would share anything.
 *
 * The `RedirectToRoute` attribute sends a refused submission back to the
 * approval centre. That route takes no parameter, so the framework's own
 * resolution is enough and no `getRedirectUrl()` override is needed here; a
 * route with parameters would need the override, so the next reader knows the
 * shape is deliberate.
 */
#[RedirectToRoute('owner.approvals.index')]
class StoreBudgetRejectionRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a reworded
     * Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'budget_rejection_failure_keys';

    /**
     * The bilingual copy of every failure this request can produce, keyed by
     * the stable rule key.
     *
     * The Indonesian line is the one the validator shows; the English line is
     * the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'catatan_penolakan.required' => ['id' => 'Alasan penolakan wajib diisi', 'en' => 'The rejection reason is required'],
        'catatan_penolakan.string' => ['id' => 'Alasan penolakan tidak valid', 'en' => 'The rejection reason is not valid'],
        'catatan_penolakan.min' => ['id' => 'Alasan penolakan minimal 3 karakter', 'en' => 'The rejection reason must be at least 3 characters'],
        'catatan_penolakan.max' => ['id' => 'Alasan penolakan maksimal 500 karakter', 'en' => 'The rejection reason may be at most 500 characters'],
    ];

    /**
     * Only the Owner may reject a budget line.
     *
     * The gate is called here, before the rules run, so an account that may
     * not decide gets a 403 instead of a validation error it could use to
     * probe the form — the POST route fails closed without a second check in
     * the controller.
     */
    public function authorize(): bool
    {
        Gate::authorize('approve');

        return true;
    }

    /**
     * The rules a budget rejection payload must satisfy.
     *
     * The reason is required, unlike the vendor queue's optional reason
     * (amendment A3 to concept/pages/owner-approvals.md:15).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'catatan_penolakan' => ['required', 'string', 'min:3', 'max:500'],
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
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->session()->flash(static::FAILURE_KEYS, $this->failureKeys($validator));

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
     * Every rule this request declares reports itself by its rule name — a
     * string rule by its studly name (`String`, `Max`, `Min`) — so the key is
     * the field plus that name in snake case, the shape the validator's own
     * message lookup uses. None of the rules is a closure, so no attribute
     * ever needs a special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
