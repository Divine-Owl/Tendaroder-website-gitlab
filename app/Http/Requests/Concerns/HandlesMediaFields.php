<?php

namespace App\Http\Requests\Concerns;

use App\Enums\MediaFolder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The media field rules and the bilingual copy shape, shared by the three
 * media screens.
 *
 * The upload, the edit and the replace validate the same fields and read the
 * result the same way: the file rules are one implementation, so the format
 * and the size limit can never drift between the screens. The wording stays
 * in each request's own `COPY` — one map per screen — while the machinery
 * that turns a failure into a pair of messages lives here.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the rules need the uploaded file and the copy is read from the request's
 * own failures.
 */
trait HandlesMediaFields
{
    /**
     * The largest file the upload accepts, in kilobytes.
     *
     * Ten megabytes, the specification's own limit
     * (concept/pages/web-manager.md:83).
     */
    private const MAX_FILE_KILOBYTES = 10240;

    /**
     * The longest alt text the form accepts.
     *
     * The column is `varchar(255)`, so an over-length value is refused here,
     * never at the database as a 500.
     */
    private const MAX_ALT_LENGTH = 255;

    /**
     * The rules an uploaded image must satisfy.
     *
     * The format is checked twice on purpose: `image` refuses a file that is
     * not an image at all, and `mimes` refuses the image formats the
     * specification does not accept (a GIF is an image, but the library takes
     * JPG, PNG and WebP).
     *
     * @return list<mixed>
     */
    protected function mediaFileRules(): array
    {
        return [
            'required',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:'.self::MAX_FILE_KILOBYTES,
        ];
    }

    /**
     * The rules the alt text must satisfy.
     *
     * The alt text is required at the form even though the column is nullable:
     * a row written by another path may lack it, and the integrity check
     * exists precisely to find those (ruling R7).
     *
     * @return list<mixed>
     */
    protected function mediaAltTextRules(): array
    {
        return ['required', 'string', 'max:'.self::MAX_ALT_LENGTH];
    }

    /**
     * The rules the folder must satisfy.
     *
     * The five folders are the enum's own cases, so a crafted payload naming
     * a sixth folder is refused before it reaches the column.
     *
     * @return list<mixed>
     */
    protected function mediaFolderRules(): array
    {
        return ['required', Rule::enum(MediaFolder::class)];
    }

    /**
     * The rules the "contoh" label must satisfy.
     *
     * @return list<mixed>
     */
    protected function mediaLabelRules(): array
    {
        return ['boolean'];
    }

    /**
     * Default the "contoh" label to true when the payload says nothing.
     *
     * Licensed stock is a placeholder until the Web Manager proves it is real
     * (ruling R6), so the label is on unless the form clears it. The form
     * posts a hidden `0` beside the checkbox, so clearing the label is an
     * explicit `0` and an absent field is the default, never an accident.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('label_contoh')) {
            $this->merge(['label_contoh' => true]);
        }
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
     * Every media rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `Max`, `Mimes`), an object rule by its class
     * short name (`Enum`) — so the key is the field plus that name in snake
     * case, the shape the validator's own message lookup uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
