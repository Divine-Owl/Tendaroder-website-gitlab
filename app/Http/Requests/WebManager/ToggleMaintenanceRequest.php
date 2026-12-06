<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The maintenance-mode toggle's payload (concept/pages/web-manager.md:157-158).
 *
 * The payload is one field: `aktif`. The form posts a hidden `0` beside the
 * `1` checkbox, so the field is always present and its absence is never
 * mistaken for "off".
 *
 * The mode is a setting, not `php artisan down` (ruling R14): a `.down` file
 * would outlive a crashed process and poison every later request, while the
 * setting is read on every request and is switched off by one POST.
 */
class ToggleMaintenanceRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a reworded
     * Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'maintenance_failure_keys';

    /**
     * The bilingual copy of every failure, keyed by the stable rule key. The
     * Indonesian line is the one the validator shows; the English line is the
     * companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'aktif.required' => [
            'id' => 'Status mode pemeliharaan wajib diisi',
            'en' => 'The maintenance mode state is required',
        ],
        'aktif.boolean' => [
            'id' => 'Status mode pemeliharaan tidak valid',
            'en' => 'The maintenance mode state is not valid',
        ],
    ];

    /**
     * Only the platform role may write, and only with the content module's
     * write.
     *
     * The two gates are called here, before the rules run, so a crafted POST
     * with no form is refused before validation: an account that holds the
     * ability but is not the platform role gets a 403 instead of a
     * validation error it could use to probe the form. The controller calls
     * the same gates again, so every mutating route authorises before it
     * acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The rules the toggle's payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'aktif' => ['required', 'boolean'],
        ];
    }

    /**
     * The screen a failed submit returns to.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.maintenance.index');
    }

    /**
     * The Indonesian half of the request's own bilingual copy.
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
     *
     * Every rule reports itself by its rule name — a string rule by its
     * studly name (`Required`), an object rule by its class short name
     * (`In`, `Exists`) — so the key is the field plus that name in snake
     * case, the shape the validator's own message lookup uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
