<?php

namespace App\Http\Requests\Auth;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * The session key holding the stable keys of the failed rules.
     *
     * The view resolves the English companion from these keys, so a
     * reworded Indonesian message never drops the English line.
     */
    public const FAILURE_KEYS = 'login_failure_keys';

    /**
     * The stable rule key of a rejected sign-in.
     */
    public const INVALID_CREDENTIALS_RULE = 'email.invalid_credentials';

    /**
     * The stable rule key of a disabled account.
     */
    public const INACTIVE_ACCOUNT_RULE = 'email.inactive_account';

    /**
     * The bilingual copy of every sign-in failure, keyed by the stable rule
     * key. The Indonesian line is the one the validator shows; the English
     * line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        self::INVALID_CREDENTIALS_RULE => [
            'id' => 'Email atau password salah',
            'en' => 'Email or password incorrect',
        ],
        self::INACTIVE_ACCOUNT_RULE => [
            'id' => 'Akun Anda dinonaktifkan',
            'en' => 'Your account is disabled',
        ],
    ];

    /**
     * Guests sign in; there is nothing to authorize yet.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Field-level copy, Indonesian-first (concept/03-account-system.md).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'password.required' => 'Password wajib diisi',
        ];
    }

    /**
     * Attempt the sign-in.
     *
     * Every role but the Web Manager signs in exactly as it always did: the
     * password is proven with `Auth::attempt()`, and the account status is
     * checked afterwards, so the "Akun Anda dinonaktifkan" message can only
     * reach a caller who already knows the password — an anonymous visitor
     * cannot use it to enumerate disabled accounts. The inactive branch must
     * also end the session `Auth::attempt()` just created, or the failed
     * sign-in leaves the account authenticated.
     *
     * The Web Manager account is the exception: it signs in with two
     * factors, so it may not be authenticated before the code is accepted.
     * Its credentials are therefore checked with the guard's
     * non-authenticating `Auth::validate()`, and the account is returned
     * for the second factor to answer.
     *
     * @return User|null The account waiting for its second factor, or null
     *                   when the sign-in is complete.
     *
     * @throws ValidationException
     */
    public function authenticate(): ?User
    {
        $credentials = [
            'email' => Str::lower(trim((string) $this->input('email'))),
            'password' => (string) $this->input('password'),
        ];

        // The account is looked up without authenticating it, so its role
        // decides which path the sign-in takes.
        $account = Auth::getProvider()->retrieveByCredentials($credentials);

        if ($account instanceof User && $account->role() === Role::WebManager) {
            return $this->authenticateWebManager($account, $credentials);
        }

        if (! Auth::attempt($credentials)) {
            $this->fail(self::INVALID_CREDENTIALS_RULE);
        }

        $user = Auth::user();

        if ($user->accountStatus() !== AccountStatus::Aktif) {
            Auth::logout();

            $this->session()->invalidate();

            $this->fail(self::INACTIVE_ACCOUNT_RULE);
        }

        return null;
    }

    /**
     * Check the credentials of a Web Manager account without authenticating
     * it.
     *
     * `Auth::attempt()` authenticates the account on success, which is
     * exactly what may not happen here: the second factor has to come
     * first. `Auth::validate()` is the guard's non-authenticating check,
     * and it keeps the guard's timing behaviour, so a wrong password is
     * not told apart from an unknown account by how long the answer takes.
     *
     * @param  array<string, string>  $credentials
     *
     * @throws ValidationException
     */
    private function authenticateWebManager(User $account, array $credentials): User
    {
        if (! Auth::validate($credentials)) {
            $this->fail(self::INVALID_CREDENTIALS_RULE);
        }

        if ($account->accountStatus() !== AccountStatus::Aktif) {
            $this->fail(self::INACTIVE_ACCOUNT_RULE);
        }

        return $account;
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
     * End the sign-in with a bilingual error.
     *
     * The error bag carries the Indonesian line of the failed rule; the
     * stable rule key is flashed beside it, so the sign-in page resolves the
     * English companion from the copy map. Comparing the message string in
     * the view would drop the English line as soon as the Indonesian copy is
     * reworded.
     *
     * @throws ValidationException
     */
    private function fail(string $rule): never
    {
        $this->session()->flash(self::FAILURE_KEYS, ['email' => [$rule]]);

        throw ValidationException::withMessages(['email' => self::COPY[$rule]['id']]);
    }
}
