<?php

namespace App\Http\Requests\Concerns;

use App\Enums\Module;
use App\Models\User;
use Closure;

/**
 * The module-permission rules shared by the staff-account screens.
 *
 * The creation form and the permissions form validate the same two facts —
 * which modules, and which abilities inside them — against the same ceiling,
 * and read the result in the same ratified shape. The bilingual copy is
 * shared too, so a line reworded for one screen never drifts from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the ceiling needs `$this->user()` and the parser needs `$this->input()`.
 */
trait HandlesModulePermissions
{
    /**
     * The bilingual copy of every module-permission failure, keyed by the
     * stable rule key. The Indonesian line is the one the validator shows;
     * the English line is the companion rendered beneath it.
     *
     * `laporan` is the fifth key of the map: the toggle of the reports
     * surface (concept/02-roles-permissions.md:89). It is read-only — the
     * ratified form refuses its write — so the read is the only toggle the
     * account may grant.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const MODULE_PERMISSION_COPY = [
        'izin_modul.required' => ['id' => 'Izin modul wajib diisi', 'en' => 'The module access is required'],
        'izin_modul.array_keys' => ['id' => 'Hanya modul Event, Vendor, Anggaran, Laporan, dan Konten yang diizinkan', 'en' => 'Only the Event, Vendor, Budgeting, Reports and Content modules are allowed'],
        'izin_modul.ability_keys' => ['id' => 'Hanya izin baca dan tulis yang diizinkan', 'en' => 'Only the read and write permissions are allowed'],
        'izin_modul.boolean' => ['id' => 'Izin modul harus berupa ya atau tidak', 'en' => 'The module permission must be a yes or a no'],
        'izin_modul.capability' => ['id' => 'Anda tidak dapat memberi izin di atas level Anda sendiri', 'en' => 'You cannot grant an access above your own level'],
    ];

    /**
     * The messages of the wildcard rules, whose attributes carry the module
     * and the ability in their name.
     *
     * @var array<string, string>
     */
    private const MODULE_PERMISSION_WILDCARD_MESSAGES = [
        'izin_modul.*.array_keys' => self::MODULE_PERMISSION_COPY['izin_modul.ability_keys']['id'],
        'izin_modul.*.read.boolean' => self::MODULE_PERMISSION_COPY['izin_modul.boolean']['id'],
        'izin_modul.*.write.boolean' => self::MODULE_PERMISSION_COPY['izin_modul.boolean']['id'],
    ];

    /**
     * The abilities a module may hold.
     *
     * @var list<string>
     */
    private const MODULE_ABILITIES = ['read', 'write'];

    /**
     * The rules a submitted module-permission map must satisfy.
     *
     * Only the five known keys, and only the read and write abilities inside
     * them: an unknown key is rejected, never stored.
     *
     * @return array<string, list<mixed>>
     */
    protected function izinModulRules(): array
    {
        return [
            'izin_modul' => ['required', 'array_keys:event,vendor,budgeting,laporan,content', $this->withinTheActorsLevel()],
            'izin_modul.*' => ['array_keys:read,write'],
            'izin_modul.*.read' => ['sometimes', 'boolean'],
            'izin_modul.*.write' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The Indonesian half of the module-permission copy.
     *
     * @return array<string, string>
     */
    protected function izinModulMessages(): array
    {
        $messages = [];

        foreach (self::MODULE_PERMISSION_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return array_merge($messages, self::MODULE_PERMISSION_WILDCARD_MESSAGES);
    }

    /**
     * The request's own copy merged with the shared module-permission copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withModulePermissionCopy(array $own): array
    {
        return array_merge(static::MODULE_PERMISSION_COPY, $own);
    }

    /**
     * The module toggles to store, in the ratified shape.
     *
     * One key per module, each holding a read and a write boolean. A module
     * with neither toggle on grants nothing, so it is omitted rather than
     * stored as a pair of false flags.
     *
     * Laporan is its own toggle, and the surface's table offers no way to
     * write it: `laporan.write` is refused on the server, so the stored map
     * holds the read only and a crafted payload can never steal the write
     * back.
     *
     * @return array<string, array{read: bool, write: bool}>
     */
    public function modulePermissions(): array
    {
        $permissions = [];

        foreach ((array) $this->input('izin_modul', []) as $module => $abilities) {
            if (! is_array($abilities)) {
                continue;
            }

            $read = (bool) ($abilities['read'] ?? false);

            // The toggle is read-only: a crafted `laporan.write` is refused
            // without a word, so the role's stored map never carries it.
            $write = $module === 'laporan'
                ? false
                : (bool) ($abilities['write'] ?? false);

            if (! $read && ! $write) {
                continue;
            }

            $permissions[(string) $module] = ['read' => $read, 'write' => $write];
        }

        return $permissions;
    }

    /**
     * The copy key of a failed `izin_modul.*` attribute.
     *
     * The wildcard attributes carry the module and the ability in their
     * name; the copy is keyed by the two shapes they share.
     */
    protected function izinModulWildcardCopyKey(string $field): string
    {
        return str_ends_with($field, '.read') || str_ends_with($field, '.write')
            ? 'izin_modul.boolean'
            : 'izin_modul.ability_keys';
    }

    /**
     * The rule that refuses an access the actor does not hold itself.
     *
     * The Manager is the highest operational level, so the comparison
     * accepts everything a full Manager holds — but it is a capability
     * comparison, not a hardcoded "a Manager may grant anything", so the
     * rule survives a future scoped role.
     *
     * Protected so a role whose ceiling is not its own module capability —
     * the Web Manager, which may mint a Manager — can override it; every
     * other caller inherits the strict comparison.
     */
    protected function withinTheActorsLevel(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $actor = $this->user();

            if (! $actor instanceof User) {
                // The ceiling defaults to closed: an actor of an unexpected
                // shape grants nothing.
                $fail(self::MODULE_PERMISSION_COPY['izin_modul.capability']['id']);

                return;
            }

            foreach ((array) $value as $module => $abilities) {
                $module = Module::tryFrom((string) $module);

                if ($module === null || ! is_array($abilities)) {
                    // The `array_keys` rules report these.
                    continue;
                }

                foreach ($abilities as $ability => $granted) {
                    if (! in_array($ability, self::MODULE_ABILITIES, true) || ! $granted) {
                        continue;
                    }

                    if (! $actor->moduleCapability($module, (string) $ability)) {
                        $fail(self::MODULE_PERMISSION_COPY['izin_modul.capability']['id']);
                    }
                }
            }
        };
    }
}
