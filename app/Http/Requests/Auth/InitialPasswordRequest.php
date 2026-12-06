<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\WebManagerNotice;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The forced first-password change (concept/pages/web-manager.md:123).
 *
 * The account that uses this form carries its initial password — set by the
 * Web Manager, by the Manager for its staff, or by the demo seed — and must
 * replace it before it may work (ruling R18).
 */
class InitialPasswordRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'initial_password_failure_keys';

    /**
     * The copy key of the refused "same password" failure.
     *
     * The line itself lives in the notice map, so the rule that refuses it
     * and the copy that shows it can never drift apart.
     */
    public const SAME_PASSWORD_KEY = 'kata_sandi_sama';

    /**
     * The bilingual copy of every failure of this screen, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'password_awal.required' => ['id' => 'Password baru wajib diisi', 'en' => 'The new password is required'],
        'password_awal.string' => ['id' => 'Password baru tidak valid', 'en' => 'The new password is not valid'],
        'password_awal.min' => ['id' => 'Password baru minimal 8 karakter', 'en' => 'The new password must be at least 8 characters'],
        'password_awal_confirmation.required' => ['id' => 'Konfirmasi password baru wajib diisi', 'en' => 'The new password confirmation is required'],
        'password_awal_confirmation.confirmed' => ['id' => 'Konfirmasi password baru tidak cocok', 'en' => 'The new password confirmation does not match'],
    ];

    /**
     * The route is `auth`-only: the account that reaches this form is signed
     * in and carries the flag, and nothing else may open it.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The rules the new password must satisfy.
     *
     * The new password must differ from the current one: the `different`
     * rule compares two input fields, and this screen compares the field
     * with the stored hash instead.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'password_awal' => [
                'required',
                'string',
                'min:8',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = $this->user();

                    if (! $user instanceof User || ! is_string($value)) {
                        return;
                    }

                    if (Hash::check($value, $user->password)) {
                        $fail(WebManagerNotice::COPY[WebManagerNotice::KATA_SANDI_SAMA]['id']);
                    }
                },
            ],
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

        foreach ($this->copy() as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared "same password" line.
     *
     * @return array<string, array{id: string, en: string}>
     */
    private function copy(): array
    {
        return array_merge(self::COPY, [
            self::SAME_PASSWORD_KEY => WebManagerNotice::COPY[WebManagerNotice::KATA_SANDI_SAMA],
        ]);
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $copy = array_merge(self::COPY, [
            self::SAME_PASSWORD_KEY => WebManagerNotice::COPY[WebManagerNotice::KATA_SANDI_SAMA],
        ]);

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
        // A closure rule reports itself by its class: the one closure of
        // this screen is the "same password" rule, and its copy key says so.
        if (! is_string($rule) || str_contains($rule, 'Closure')) {
            return self::SAME_PASSWORD_KEY;
        }

        // An object rule reports itself by its class name. The short name is
        // what the validator's own message lookup uses, so the copy key has
        // to be the short name too — otherwise the English companion of that
        // field is silently dropped.
        $name = Str::snake(class_basename((string) $rule));

        return $field.'.'.$name;
    }
}
