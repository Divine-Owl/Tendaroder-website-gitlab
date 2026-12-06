<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Models\User;
use App\Support\RedirectMap;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The redirect form's payload (concept/12-seo-content.md:146-148).
 *
 * Both sides of an entry are site-relative paths, never route names and
 * never an outside address (ruling R11): the old site's URLs point at pages
 * that do not exist yet, and a route rename must not break the map.
 *
 * The source may not begin with one of the application's own prefixes: a
 * redirect out of `/admin` would take the platform's screens away.
 */
class StoreRedirectRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     */
    public const FAILURE_KEYS = 'seo_redirect_failure_keys';

    /**
     * The bilingual copy of every redirect failure, keyed by the stable rule
     * key. The Indonesian line is the one the validator shows; the English
     * line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'dari.required' => ['id' => 'Path lama wajib diisi', 'en' => 'The old path is required'],
        'dari.string' => ['id' => 'Path lama tidak valid', 'en' => 'The old path is not valid'],
        'dari.max' => ['id' => 'Path lama maksimal 2048 karakter', 'en' => 'The old path may be at most 2048 characters'],
        'dari.path_situs' => ['id' => 'Path lama harus diawali / tunggal dan bukan path protokol-relatif', 'en' => 'The old path must begin with a single / and not be protocol/backslash-relative'],
        'dari.bukan_prefix_internal' => ['id' => 'Path lama tidak boleh diawali path internal situs', 'en' => 'The old path may not begin with one of the site’s own internal paths'],
        'dari.sumber_unik' => ['id' => 'Path lama sudah dipakai pada peta pengalihan', 'en' => 'The old path is already in the redirect map'],
        'ke.required' => ['id' => 'Path baru wajib diisi', 'en' => 'The new path is required'],
        'ke.string' => ['id' => 'Path baru tidak valid', 'en' => 'The new path is not valid'],
        'ke.max' => ['id' => 'Path baru maksimal 2048 karakter', 'en' => 'The new path may be at most 2048 characters'],
        'ke.path_situs' => ['id' => 'Path baru harus diawali / tunggal dan bukan path protokol-relatif', 'en' => 'The new path must begin with a single / and not be protocol/backslash-relative'],
        'ke.bukan_diri_sendiri' => ['id' => 'Path baru harus berbeda dari path lama', 'en' => 'The new path must differ from the old path'],
    ];

    /**
     * Only the platform role may write, and only with the content module's
     * write.
     *
     * The two gates are called here, before the rules run, so an account
     * that holds the ability but is not the platform role gets a 403
     * instead of a validation error it could use to probe the form.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The rules a redirect payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $this->registerRedirectRules();

        return [
            'dari' => [
                'required',
                'string',
                'max:2048',
                'path_situs',
                'bukan_prefix_internal',
                'sumber_unik',
            ],
            'ke' => [
                'required',
                'string',
                'max:2048',
                'path_situs',
                'bukan_diri_sendiri',
            ],
        ];
    }

    /**
     * Trim the two paths before the rules run.
     */
    protected function prepareForValidation(): void
    {
        foreach (['dari', 'ke', 'dari_lama'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => trim((string) $this->input($field))]);
            }
        }
    }

    /**
     * The screen a failed submit returns to.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.seo.redirects.create');
    }

    /**
     * Whether the source is already in the map.
     *
     * The map is read from the settings row, never from the cache: the cache
     * is cleared after the commit, so it may still hold the previous map.
     */
    protected function sourceAlreadyInMap(string $dari): bool
    {
        return $this->sourceExistsInMap($dari);
    }

    /**
     * Whether the source is in the map.
     *
     * The two questions are separate: an entry that is being edited is in
     * the map (it must exist) and it also holds its own source (so the same
     * source is not a duplicate).
     */
    protected function sourceExistsInMap(string $dari): bool
    {
        return array_key_exists(RedirectMap::normalise($dari), RedirectMap::stored());
    }

    /**
     * Register the rules the framework does not ship.
     *
     * Each one is registered under a stable name, so the failure names its
     * own rule key and its own bilingual line.
     */
    private function registerRedirectRules(): void
    {
        ValidatorFacade::extend('path_situs', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            $path = trim((string) $value);

            if (! str_starts_with($path, '/')) {
                return false;
            }

            // A protocol-relative (`//host`) or backslash-relative (`/\host`)
            // path would be an open redirect — reject both.
            return ! str_starts_with($path, '//') && ! str_starts_with($path, '/\\');
        });

        ValidatorFacade::extend('bukan_prefix_internal', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            return ! RedirectMap::isReserved((string) $value);
        });

        ValidatorFacade::extend('bukan_diri_sendiri', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            $dari = (string) ($validator->getData()['dari'] ?? '');

            return RedirectMap::normalise((string) $value) !== RedirectMap::normalise($dari);
        });

        ValidatorFacade::extend('sumber_unik', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            return ! $this->sourceAlreadyInMap((string) $value);
        });

        ValidatorFacade::extend('sumber_ada', function (string $attribute, mixed $value, array $parameters, Validator $validator): bool {
            return $this->sourceExistsInMap((string) $value);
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

        foreach (static::COPY as $key => $copy) {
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
     * Every rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `Max`), a registered rule by the name it was
     * registered under (`PathSitus`) — so the key is the field plus that
     * name in snake case.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
