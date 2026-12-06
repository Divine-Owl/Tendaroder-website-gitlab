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
 * The import file's payload (concept/12-seo-content.md:146-148).
 *
 * The file is the map's interchange format: a CSV of two columns or a JSON
 * object of `{old path: new path}`. The request checks the file itself; the
 * rows are parsed and checked by the controller, so a bad row can be named
 * by its number.
 */
class ImportRedirectsRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     */
    public const FAILURE_KEYS = 'seo_import_failure_keys';

    /**
     * The bilingual copy of every import failure, keyed by the stable rule
     * key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'berkas.required' => ['id' => 'Berkas wajib diisi', 'en' => 'The file is required'],
        'berkas.file' => ['id' => 'Berkas tidak valid', 'en' => 'The file is not valid'],
        'berkas.mimes' => ['id' => 'Berkas harus berupa CSV, TXT, atau JSON', 'en' => 'The file must be a CSV, a TXT or a JSON'],
        'berkas.max' => ['id' => 'Berkas maksimal 2048 kilobyte', 'en' => 'The file may be at most 2048 kilobytes'],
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
     * The rules the file must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'berkas' => ['required', 'file', 'mimes:csv,txt,json', 'max:2048'],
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
