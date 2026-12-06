<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The robots.txt payload (concept/12-seo-content.md:101).
 *
 * The file is the Web Manager's own, so the text is checked line by line:
 * a line that is not a directive the crawlers know is a typo that silently
 * does nothing, and a silent typo is worse than a refusal.
 */
class UpdateRobotsRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     */
    public const FAILURE_KEYS = 'seo_robots_failure_keys';

    /**
     * The bilingual copy of every robots failure, keyed by the stable rule
     * key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'robots.required' => ['id' => 'Isi robots.txt wajib diisi', 'en' => 'The robots.txt content is required'],
        'robots.string' => ['id' => 'Isi robots.txt tidak valid', 'en' => 'The robots.txt content is not valid'],
        'robots.max' => ['id' => 'Isi robots.txt maksimal 20000 karakter', 'en' => 'The robots.txt content may be at most 20000 characters'],
        'robots.directive' => ['id' => 'Setiap baris harus berupa perintah robots yang dikenal', 'en' => 'Every line must be a robots directive the crawlers know'],
    ];

    /**
     * Only the platform role may write, and only with the content module's
     * write.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The rules a robots payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $this->registerRobotsRule();

        return [
            'robots' => ['required', 'string', 'max:20000', 'directive'],
        ];
    }

    /**
     * The screen a failed submit returns to.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.seo.index');
    }

    /**
     * Register the rule the framework does not ship.
     *
     * It is registered under a stable name, so the failure names its own
     * rule key and its own bilingual line.
     */
    private function registerRobotsRule(): void
    {
        ValidatorFacade::extend('directive', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            $lines = preg_split('/\R/', (string) $value) ?: [];

            foreach ($lines as $line) {
                $line = trim($line);

                // An empty line separates the groups of directives.
                if ($line === '') {
                    continue;
                }

                if (preg_match('/^(allow|disallow|user-agent|sitemap|crawl-delay)\s*:/i', $line) !== 1) {
                    return false;
                }
            }

            return true;
        });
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
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
