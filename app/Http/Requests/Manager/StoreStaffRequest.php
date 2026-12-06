<?php

namespace App\Http\Requests\Manager;

use App\Enums\StaffSubclass;
use App\Http\Requests\Concerns\HandlesModulePermissions;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

#[RedirectToRoute('manager.staff.create')]
class StoreStaffRequest extends FormRequest
{
    use HandlesModulePermissions;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'staff_failure_keys';

    /**
     * The bilingual copy of every staff-creation failure, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'nama.required' => ['id' => 'Nama wajib diisi', 'en' => 'The name is required'],
        'nama.string' => ['id' => 'Nama tidak valid', 'en' => 'The name is not valid'],
        'nama.max' => ['id' => 'Nama maksimal 255 karakter', 'en' => 'The name may be at most 255 characters'],
        'email.required' => ['id' => 'Email wajib diisi', 'en' => 'The email is required'],
        'email.email' => ['id' => 'Format email tidak valid', 'en' => 'The email format is invalid'],
        'email.max' => ['id' => 'Email maksimal 255 karakter', 'en' => 'The email may be at most 255 characters'],
        'email.unique' => ['id' => 'Email sudah terdaftar', 'en' => 'This email is already registered'],
        'telepon.required' => ['id' => 'Nomor telepon wajib diisi', 'en' => 'The phone number is required'],
        'telepon.string' => ['id' => 'Nomor telepon tidak valid', 'en' => 'The phone number is not valid'],
        'telepon.max' => ['id' => 'Nomor telepon maksimal 255 karakter', 'en' => 'The phone number may be at most 255 characters'],
        'telepon.unique' => ['id' => 'Nomor telepon sudah terdaftar', 'en' => 'This phone number is already registered'],
        'password_awal.required' => ['id' => 'Password awal wajib diisi', 'en' => 'The initial password is required'],
        'password_awal.string' => ['id' => 'Password awal tidak valid', 'en' => 'The initial password is not valid'],
        'password_awal.min' => ['id' => 'Password awal minimal 8 karakter', 'en' => 'The initial password must be at least 8 characters'],
        'password_awal_confirmation.required' => ['id' => 'Konfirmasi password awal wajib diisi', 'en' => 'The initial password confirmation is required'],
        'password_awal_confirmation.confirmed' => ['id' => 'Konfirmasi password awal tidak cocok', 'en' => 'The initial password confirmation does not match'],
        'sub_kelas_staff.required' => ['id' => 'Sub-kelas wajib diisi', 'en' => 'The sub-class is required'],
        'sub_kelas_staff.enum' => ['id' => 'Sub-kelas tidak valid', 'en' => 'The sub-class is not valid'],
    ];

    /**
     * The unique indexes of `users`, mapped to the field they guard.
     *
     * @var array<string, string>
     */
    private const UNIQUE_INDEXES = [
        'users_email_unique' => 'email',
        'users_telepon_unique' => 'telepon',
    ];

    /**
     * The SQLSTATE of an integrity-constraint violation (MariaDB).
     */
    private const INTEGRITY_VIOLATION = '23000';

    /**
     * Only a Manager may create a Staff account.
     *
     * The gate is called here, before the rules run, so an account outside
     * the Manager role gets a 403 instead of a validation error it could
     * use to probe the form — which email is taken, for instance. The
     * controller calls the same gate again, so every mutating route
     * authorises before it acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('manage-staff');

        return true;
    }

    /**
     * Normalise the email and the phone before the rules run.
     *
     * A unique rule compares the raw input against the stored column, so
     * `Foo@Example.com ` would pass validation against a stored
     * `foo@example.com` and only fail at the database index — a 500 instead
     * of a friendly error. The normalisation is the one the registration
     * and sign-in flows use, so the four account-creation forms agree.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $telepon = $this->input('telepon');

        $this->merge([
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'telepon' => is_string($telepon)
                ? Str::of($telepon)->replaceMatches('/[\s+\-()]/', '')->toString()
                : $telepon,
        ]);
    }

    /**
     * The rules the staff-creation payload must satisfy.
     *
     * There is no `peran` rule: the account's role is forced server-side,
     * so a payload carrying one is ignored rather than honoured.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // The columns are `varchar(255)`: an over-length value is
            // refused here, never at the database as a 500.
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            // `users.telepon` is mandatory and unique, so the form carries
            // it even though the spec's field table does not list it.
            'telepon' => ['required', 'string', 'max:255', 'unique:users'],
            'password_awal' => ['required', 'string', 'min:8'],
            // The `confirmed` rule compares the field with the input named
            // `{field}_confirmation`.
            'password_awal_confirmation' => ['required', 'confirmed:password_awal'],
            'sub_kelas_staff' => ['required', Rule::enum(StaffSubclass::class)],
            // The module rules and the ceiling are shared with the
            // permissions screen: one implementation, never a drifting copy.
            ...$this->izinModulRules(),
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

        return array_merge($messages, $this->izinModulMessages());
    }

    /**
     * Turn a unique-constraint violation into an inline validation error.
     *
     * The unique rules cannot stop two simultaneous creations: both pass
     * validation before either row exists. The database index is the
     * backstop, so its violation is caught here and turned into an ordinary
     * inline validation error on the offending field. Every other query
     * failure is rethrown unchanged — a real outage must not look like
     * "email already taken".
     *
     * @throws ValidationException
     */
    public function failOnDuplicate(QueryException $exception): never
    {
        $field = $this->duplicatedField($exception);

        if ($field === null) {
            throw $exception;
        }

        $this->flashFailureKeys([$field => [$field.'.unique']]);

        throw ValidationException::withMessages([
            $field => self::COPY[$field.'.unique']['id'],
        ])->redirectTo(route('manager.staff.create'));
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $copy = self::withModulePermissionCopy(self::COPY);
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
        // A closure rule reports itself by its class; the attribute it
        // failed on tells the copy which field it belongs to.
        if (! is_string($rule) || str_contains($rule, 'Closure')) {
            return 'izin_modul.capability';
        }

        // An object rule (`Rule::enum`) reports itself by its class name.
        // The short name is what the validator's own message lookup uses,
        // so the copy key has to be the short name too — otherwise the
        // English companion of that field is silently dropped.
        $name = Str::snake(class_basename($rule));

        // The wildcard attributes carry the module and the ability in their
        // name; the shared rule says which copy key they share.
        if (str_starts_with($field, 'izin_modul.')) {
            return $this->izinModulWildcardCopyKey($field);
        }

        return $field.'.'.$name;
    }

    /**
     * The field whose unique index the database rejected, or null when the
     * failure is not one of the two unique indexes.
     */
    private function duplicatedField(QueryException $exception): ?string
    {
        if ((string) $exception->getCode() !== self::INTEGRITY_VIOLATION) {
            return null;
        }

        // The framework names the index that rejected the insert. That
        // structured value is authoritative; the message scan stays as the
        // fallback for a driver that does not fill the property in.
        if ($exception instanceof UniqueConstraintViolationException && $exception->index !== null) {
            return self::UNIQUE_INDEXES[$exception->index] ?? null;
        }

        foreach (self::UNIQUE_INDEXES as $index => $field) {
            if (str_contains($exception->getMessage(), $index)) {
                return $field;
            }
        }

        return null;
    }
}
