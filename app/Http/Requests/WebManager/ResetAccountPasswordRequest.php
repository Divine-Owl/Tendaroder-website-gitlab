<?php

namespace App\Http\Requests\WebManager;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The Web Manager's password-reset payload.
 *
 * A reset is what an operator does when a credential may be compromised: it
 * sets a new initial password, marks the account as having to replace it at
 * its next sign-in, and ends the account's live sessions
 * (concept/pages/web-manager.md:123).
 */
#[RedirectToRoute('admin.users.password.edit')]
class ResetAccountPasswordRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'web_manager_password_failure_keys';

    /**
     * The bilingual copy of every reset failure, keyed by the stable rule
     * key. The Indonesian line is the one the validator shows; the English
     * line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'password_awal.required' => ['id' => 'Password awal wajib diisi', 'en' => 'The initial password is required'],
        'password_awal.string' => ['id' => 'Password awal tidak valid', 'en' => 'The initial password is not valid'],
        'password_awal.min' => ['id' => 'Password awal minimal 8 karakter', 'en' => 'The initial password must be at least 8 characters'],
        'password_awal_confirmation.required' => ['id' => 'Konfirmasi password awal wajib diisi', 'en' => 'The initial password confirmation is required'],
        'password_awal_confirmation.confirmed' => ['id' => 'Konfirmasi password awal tidak cocok', 'en' => 'The initial password confirmation does not match'],
    ];

    /**
     * Only the Web Manager may reset an account's password.
     *
     * The gate is called here, before the rules run, so an account outside
     * the technical role gets a 403 instead of a validation error. The
     * controller calls the same gate again, with the target bound, so every
     * mutating route authorises before it acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('manageAccounts', $this->route('user'));

        return true;
    }

    /**
     * The rules the reset payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'password_awal' => ['required', 'string', 'min:8'],
            // The `confirmed` rule compares the field with the input named
            // `{field}_confirmation`.
            'password_awal_confirmation' => ['required', 'confirmed:password_awal'],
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
     * Return a failed submission to the reset form of the account it belongs
     * to.
     *
     * The route carries the target as a parameter, and the framework
     * resolves the declared route name without one, so the URL is built from
     * the bound account here.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.users.password.edit', $this->route('user'));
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
     */
    private function copyKey(string $field, mixed $rule): string
    {
        // An object rule reports itself by its class name. The short name is
        // what the validator's own message lookup uses, so the copy key has
        // to be the short name too — otherwise the English companion of that
        // field is silently dropped.
        $name = Str::snake(class_basename((string) $rule));

        return $field.'.'.$name;
    }
}
