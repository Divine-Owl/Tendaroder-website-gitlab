<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Self-service profile update: name, email, phone, optional password.
 * Role/permissions are never part of this payload.
 */
class UpdateProfileRequest extends FormRequest
{
    public const FAILURE_KEYS = 'profile_failure_keys';

    /** @var array<string, array{id: string, en: string}> */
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
        'current_password.required' => ['id' => 'Password saat ini wajib diisi', 'en' => 'Your current password is required'],
        'current_password.current_password' => ['id' => 'Password saat ini tidak cocok', 'en' => 'Your current password is incorrect'],
        'password.string' => ['id' => 'Password baru tidak valid', 'en' => 'The new password is not valid'],
        'password.min' => ['id' => 'Password baru minimal 8 karakter', 'en' => 'The new password must be at least 8 characters'],
        'password.confirmed' => ['id' => 'Konfirmasi password baru tidak cocok', 'en' => 'The new password confirmation does not match'],
        'password.different' => ['id' => 'Password baru harus berbeda dari password saat ini', 'en' => 'The new password must be different from your current password'],
    ];

    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $telepon = $this->input('telepon');

        $normalizedPhone = is_string($telepon)
            ? Str::of($telepon)->replaceMatches('/[\s+\-()]/', '')->toString()
            : $telepon;

        $this->merge([
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'telepon' => $normalizedPhone === '' ? null : $normalizedPhone,
        ]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $userId = $this->user()?->getKey();

        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'telepon' => ['required', 'string', 'max:255', Rule::unique('users', 'telepon')->ignore($userId)],
            // Current password is required only when changing the password.
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => [
                'nullable', 'string', 'min:8', 'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = $this->user();
                    if (! $user instanceof User || ! is_string($value) || $value === '') {
                        return;
                    }
                    if (Hash::check($value, $user->password)) {
                        $fail(self::COPY['password.different']['id']);
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $messages = [];
        foreach (self::COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }
        return $messages;
    }

    /** @param array<string, list<string>> $failureKeys @return array<string, list<string>> */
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

    protected function failedValidation(Validator $validator): void
    {
        $keys = [];
        foreach ($validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $keys[$field][] = $field.'.'.Str::snake((string) $rule);
            }
        }
        // Map the closure rule to our stable key.
        if (isset($keys['password'])) {
            $keys['password'] = array_map(function (string $k): string {
                return str_contains($k, 'Closure') ? 'password.different' : $k;
            }, $keys['password']);
        }
        $this->session()->flash(self::FAILURE_KEYS, $keys);
        parent::failedValidation($validator);
    }
}
