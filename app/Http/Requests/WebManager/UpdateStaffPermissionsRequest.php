<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Role;
use App\Enums\StaffSubclass;
use App\Http\Requests\Concerns\HandlesModulePermissions;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Web Manager's staff-permissions payload.
 *
 * The screen edits two facts of a Staff account: its sub-class and its
 * module toggles (concept/pages/web-manager.md:122). Nothing else on the
 * account is editable here, so a payload carrying another field is ignored
 * rather than honoured.
 */
#[RedirectToRoute('admin.users.permissions.edit')]
class UpdateStaffPermissionsRequest extends FormRequest
{
    use HandlesModulePermissions;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the creation screen's: the two
     * forms must not overwrite each other's failures. The view resolves the
     * English companion from these keys, so a reworded Indonesian message
     * never drops the English line.
     */
    public const FAILURE_KEYS = 'web_manager_permissions_failure_keys';

    /**
     * The bilingual copy of every permissions-screen failure that is not a
     * module-permission failure, keyed by the stable rule key.
     *
     * The `izin_modul.*` entries are shared with the creation screen through
     * the trait, so the two screens can never disagree on that copy.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'sub_kelas_staff.required' => ['id' => 'Sub-kelas wajib diisi', 'en' => 'The sub-class is required'],
        'sub_kelas_staff.enum' => ['id' => 'Sub-kelas tidak valid', 'en' => 'The sub-class is not valid'],
    ];

    /**
     * Only the Web Manager may change a Staff account's permissions.
     *
     * The gate is called here, before the rules run, so an account outside
     * the technical role gets a 403 instead of a validation error. The
     * controller calls the same gate again, with the target bound, so every
     * mutating route authorises before it acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('manageAccounts', $this->route('user'));

        // The screen edits a Staff account's toggles only: a Client and a
        // Manager hold none, so a crafted URL gets a 403 rather than a form.
        $target = $this->route('user');

        abort_unless(
            $target instanceof User && $target->role() === Role::Staff,
            403,
        );

        return true;
    }

    /**
     * The rules the permissions payload must satisfy.
     *
     * The screen edits two things — the sub-class and the module toggles —
     * so only those two are validated. There is no `nama`, `email`,
     * `telepon`, `password` or `peran` rule: a payload carrying them is
     * ignored rather than honoured.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'sub_kelas_staff' => ['required', Rule::enum(StaffSubclass::class)],
            // The module rules and the ceiling are shared with the creation
            // screen: one implementation, never a drifting copy.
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
     * Return a failed submission to the edit form of the account it belongs
     * to.
     *
     * The route carries the target as a parameter, and the framework
     * resolves the declared route name without one, so the URL is built from
     * the bound account here.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.users.permissions.edit', $this->route('user'));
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
     * The Web Manager may create a Manager, who holds every module with both
     * abilities, so its own read-only operational capability is not the
     * ceiling here. The shape rules still refuse an unknown module or
     * ability.
     */
    protected function withinTheActorsLevel(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {};
    }
}
