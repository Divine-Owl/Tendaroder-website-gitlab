<?php

namespace App\Http\Requests\Concerns;

use App\Enums\VendorStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The vendor field rules and their bilingual copy, shared by the two vendor
 * screens.
 *
 * The add form and the edit form validate the same five fields and read the
 * result the same way, so a vendor's fields reworded for one screen can never
 * drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the copy is read from the request's own failures.
 */
trait HandlesVendorFields
{
    /**
     * The bilingual copy of every vendor-field failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const VENDOR_FIELD_COPY = [
        'nama_vendor.required' => ['id' => 'Nama vendor wajib diisi',            'en' => 'The vendor name is required'],
        'nama_vendor.string' => ['id' => 'Nama vendor tidak valid',           'en' => 'The vendor name is not valid'],
        'nama_vendor.max' => ['id' => 'Nama vendor maksimal 255 karakter',   'en' => 'The vendor name may be at most 255 characters'],
        'jenis_vendor.required' => ['id' => 'Jenis layanan wajib diisi',           'en' => 'The service type is required'],
        'jenis_vendor.string' => ['id' => 'Jenis layanan tidak valid',           'en' => 'The service type is not valid'],
        'jenis_vendor.max' => ['id' => 'Jenis layanan maksimal 255 karakter', 'en' => 'The service type may be at most 255 characters'],
        'alamat.string' => ['id' => 'Alamat tidak valid',                'en' => 'The address is not valid'],
        'alamat.max' => ['id' => 'Alamat maksimal 500 karakter',        'en' => 'The address may be at most 500 characters'],
        'kontak.string' => ['id' => 'Kontak tidak valid',                'en' => 'The contact is not valid'],
        'kontak.max' => ['id' => 'Kontak maksimal 100 karakter',        'en' => 'The contact may be at most 100 characters'],
        'status_vendor.required' => ['id' => 'Status wajib dipilih',                'en' => 'The status is required'],
        'status_vendor.enum' => ['id' => 'Status tidak valid',                'en' => 'The status is not valid'],
    ];

    /**
     * The rules the vendor fields must satisfy.
     *
     * The name and service type are required strings bounded by their columns.
     * The address and contact are optional. The status is a controlled enum.
     *
     * @return array<string, list<mixed>>
     */
    protected function vendorFieldRules(): array
    {
        return [
            // The column is `varchar(255)`: an over-length value is refused
            // here, never at the database as a 500.
            'nama_vendor' => ['required', 'string', 'max:255'],
            'jenis_vendor' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'status_vendor' => ['required', Rule::enum(VendorStatus::class)],
        ];
    }

    /**
     * The Indonesian half of the shared vendor-field copy.
     *
     * @return array<string, string>
     */
    protected function vendorFieldMessages(): array
    {
        $messages = [];

        foreach (self::VENDOR_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared vendor-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withVendorFieldCopy(array $own): array
    {
        return array_merge(self::VENDOR_FIELD_COPY, $own);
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
        $copy = static::withVendorFieldCopy(static::COPY);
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
     * Every rule reports itself by its rule name — a string rule by its
     * studly name (`Required`, `String`, `Max`), an object rule by its
     * class short name. `Rule::enum()` reports as `Enum`, so the key is
     * `status_vendor.Enum` for an enum failure. None of the vendor rules
     * is a closure, so no attribute ever needs a special key.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
