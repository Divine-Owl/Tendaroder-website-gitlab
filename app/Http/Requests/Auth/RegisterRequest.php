<?php

namespace App\Http\Requests\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[RedirectToRoute('register')]
class RegisterRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'register_failure_keys';

    /**
     * The bilingual copy of every registration failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'nama.required' => ['id' => 'Nama wajib diisi', 'en' => 'The name is required'],
        'nama.string' => ['id' => 'Nama tidak valid', 'en' => 'The name is not valid'],
        'nama.max' => ['id' => 'Nama maksimal 255 karakter', 'en' => 'The name may be at most 255 characters'],
        'email.required' => ['id' => 'Email wajib diisi', 'en' => 'Email is required'],
        'email.email' => ['id' => 'Format email tidak valid', 'en' => 'The email format is invalid'],
        'email.max' => ['id' => 'Email maksimal 255 karakter', 'en' => 'The email may be at most 255 characters'],
        'email.unique' => ['id' => 'Email sudah terdaftar', 'en' => 'This email is already registered'],
        'telepon.required' => ['id' => 'Nomor telepon wajib diisi', 'en' => 'Phone number is required'],
        'telepon.string' => ['id' => 'Nomor telepon tidak valid', 'en' => 'The phone number is not valid'],
        'telepon.max' => ['id' => 'Nomor telepon maksimal 255 karakter', 'en' => 'The phone number may be at most 255 characters'],
        'telepon.unique' => ['id' => 'Nomor telepon sudah terdaftar', 'en' => 'This phone number is already registered'],
        'password.required' => ['id' => 'Password wajib diisi', 'en' => 'Password is required'],
        'password.string' => ['id' => 'Password tidak valid', 'en' => 'The password is not valid'],
        'password.min' => ['id' => 'Password minimal 8 karakter', 'en' => 'The password must be at least 8 characters'],
        'password.confirmed' => ['id' => 'Konfirmasi password tidak cocok', 'en' => 'The password confirmation does not match'],
        'terms.required' => ['id' => 'Anda harus menyetujui Syarat & Ketentuan', 'en' => 'You must accept the Terms & Conditions'],
        'terms.accepted' => ['id' => 'Anda harus menyetujui Syarat & Ketentuan', 'en' => 'You must accept the Terms & Conditions'],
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
     * Guests register; there is nothing to authorize yet.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise the name, the email and the phone before the rules run.
     *
     * A unique rule compares the raw input against the stored column, so
     * `Foo@Example.com ` would pass validation against a stored
     * `foo@example.com` and only fail at the database index — a 500 instead
     * of a friendly error. Normalising first makes both spellings the same
     * account, and keeps registration and sign-in in agreement:
     * `LoginRequest` lower-cases and trims the email the same way.
     *
     * The name is trimmed too: the account's name is stored as the visitor
     * typed it, without the spaces that surround it.
     */
    protected function prepareForValidation(): void
    {
        $nama = $this->input('nama');
        $email = $this->input('email');
        $telepon = $this->input('telepon');

        $this->merge([
            'nama' => is_string($nama) ? trim($nama) : $nama,
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'telepon' => is_string($telepon)
                ? Str::of($telepon)->replaceMatches('/[\s+\-()]/', '')->toString()
                : $telepon,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // The name is collected from the form: `users.nama` is
            // `varchar(255)` and `NOT NULL`, so an over-length value is
            // refused here, never at the database as a 500. `string` rejects
            // an array input: such a value passes `required`, and the cast
            // in `createAccount()` would turn it into an "Array to string
            // conversion" error — a 500.
            'nama' => ['required', 'string', 'max:255'],
            // The columns are `varchar(255)`: an over-length value is
            // refused here, never at the database as a 500.
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            // `string` rejects an array input: such a value passes
            // `required`, and the casts in `createAccount()` would turn it
            // into an "Array to string conversion" error — a 500.
            'telepon' => ['required', 'string', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['required', 'accepted'],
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
     * Create the Client account this request describes.
     *
     * The unique rules cannot stop two simultaneous registrations: both
     * pass validation before either row exists. The database index is the
     * backstop, so its violation is caught here and turned into an ordinary
     * inline validation error on the offending field. Every other query
     * failure is rethrown unchanged — a real outage must not look like
     * "email already taken".
     *
     * @throws ValidationException
     */
    public function createAccount(): User
    {
        try {
            return User::create([
                'nama' => (string) $this->input('nama'),
                'email' => (string) $this->input('email'),
                'telepon' => (string) $this->input('telepon'),
                'password' => (string) $this->input('password'),
                'peran' => Role::Client,
                'status' => AccountStatus::Aktif,
            ]);
        } catch (QueryException $exception) {
            $this->failOnDuplicate($exception);
        }
    }

    /**
     * Turn a unique-constraint violation into an inline validation error.
     *
     * The unique rules cannot stop two simultaneous registrations: both
     * pass validation before either row exists. The database index is the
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
        ])->redirectTo(route('register'));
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
                $keys[$field][] = $field.'.'.Str::kebab($rule);
            }
        }

        return $keys;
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
