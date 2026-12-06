<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\Module;
use App\Enums\Role;
use App\Enums\StaffSubclass;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// `is_aio` is deliberately NOT fillable: it is a platform-wide elevation
// flag that only the deployment sets directly on a row (the dev AIO
// account). A request payload — or any future `$user->fill($validated)` —
// must never be able to mint a platform admin. The column and its boolean
// cast stay, so the flag still reads on the saved row.
#[Fillable(['nama', 'email', 'telepon', 'password', 'peran', 'status', 'sub_kelas_staff', 'izin_modul', 'vendor_id'])]
#[Hidden(['password', 'two_factor_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'peran' => Role::class,
            'status' => AccountStatus::class,
            // The temporary first password: the account must replace it at
            // its first sign-in (concept/pages/web-manager.md:123).
            'harus_ganti_password' => 'boolean',
            'is_aio' => 'boolean',
            'sub_kelas_staff' => StaffSubclass::class,
            'izin_modul' => 'array',
            // The vendor record a vendor account belongs to (owner decision
            // 2026-11-09). Null for every other role.
            'vendor_id' => 'integer',
            'password' => 'hashed',
            // The two-factor secret is a credential: it is encrypted at rest
            // by the framework's own cast, and it is never fillable — a
            // request payload may not set it.
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Whether this account has completed its two-factor enrolment.
     *
     * The enrolment is complete only once the account has proved it can
     * generate a code; until then the account may not sign in.
     */
    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    /**
     * The account's operational role.
     */
    public function role(): Role
    {
        return $this->peran;
    }

    /**
     * The staff sub-class, or null for every other role.
     */
    public function staffSubclass(): ?StaffSubclass
    {
        return $this->sub_kelas_staff;
    }

    /**
     * The account's active/inactive state.
     */
    public function accountStatus(): AccountStatus
    {
        return $this->status;
    }

    /**
     * The vendor record a vendor account belongs to.
     *
     * Resolved through the soft-delete scope, exactly as the relation row
     * resolves its vendor: a deactivated vendor record stays readable from the
     * account it once owned. The portal refuses an account whose pointer is
     * null, so the relation is never the only guard.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class)->withTrashed();
    }

    /**
     * Whether this account must replace its password before it may work.
     *
     * The flag is set by the Web Manager when it creates an account or resets
     * a password (concept/pages/web-manager.md:123). It is never fillable: a
     * request payload may not set it, only the controller may.
     */
    public function mustChangePassword(): bool
    {
        return (bool) $this->harus_ganti_password;
    }

    /**
     * Whether this account's own per-module toggles grant the given ability.
     *
     * Reads only this user's `izin_modul`; role-level capability lives elsewhere.
     * Modules absent from the toggles, and absent keys within them, grant nothing.
     *
     * @param  string  $ability  'read' or 'write'
     */
    public function staffModulePermission(Module $module, string $ability): bool
    {
        $permissions = $this->izin_modul ?? [];

        return (bool) ($permissions[$module->value][$ability] ?? false);
    }

    /**
     * Whether this account may reach the reports surface at all.
     *
     * The Laporan toggle is the surface's entry gate: `izin_modul['laporan']['read']`
     * is the key, `false` is the default, so an account created with no `laporan`
     * key may not open `/reports` at all (concept/02-roles-permissions.md:89 — the
     * operational reports are a matrix row of their own, opened by the toggle and
     * not by the module's read). A Manager, the Owner and the Web Manager hold the
     * surface on their role, because `moduleCapability()` grants every read, so
     * the toggle never applies to them: the surface is reached through the toggles
     * of a Staff account, or through the role.
     *
     * This accessor corrects the drift at `02:89`: the built gates had used the
     * report's own `Module` read as the only sentence on `/reports`, so a Staff
     * holding Event read could already open the event report. The toggle is the
     * door; the module read is still the content of each report.
     *
     * No new `Module` case is added: the JSON column carries the key without a
     * migration, and the enum stays on modules.
     */
    public function reportAccess(): bool
    {
        foreach ([Role::Manager->value, Role::Owner->value, Role::WebManager->value] as $value) {
            if ($this->role()->value === $value) {
                // The role grants the surface; nothing else to decode.
                return true;
            }
        }

        return (bool) ($this->izin_modul['laporan']['read'] ?? false);
    }

    /**
     * Whether this account may read or write the given operational module.
     *
     * Covers the four operational modules only (event, vendor, budgeting,
     * content). A Manager holds every module; the Owner reads operational data
     * but never writes it; the Web Manager reads every module and writes the
     * **content** module — the media library, the site's content, the
     * configuration and the SEO are its own (concept/02-roles-permissions.md,
     * key rule 8); a Staff account follows the toggles its Manager set; a
     * Client holds no operational-module access, since its own bookings and
     * budget summary are self-scoped queries.
     *
     * The Web Manager's write over the content module is a *capability*, not a
     * permission to reach the platform: the `/admin` screens ask for the
     * platform role as well, so a Manager that holds the same module's write
     * still gets 403 there (ruling R23).
     *
     * For a Staff account, write implies read: a granted `write` toggle
     * satisfies `read` whether or not the `read` toggle is set. The stored
     * toggles stay independent — `staffModulePermission()` still reports
     * exactly what was stored — but the write path redirects to a read-gated
     * screen, and an account that may mutate a module must be able to see the
     * result. Reading the implication here keeps it at the one place every
     * route consults.
     *
     * @param  string  $ability  'read' or 'write'
     */
    public function moduleCapability(Module $module, string $ability): bool
    {
        return match ($this->role()) {
            Role::Manager => in_array($ability, ['read', 'write'], true),
            Role::Owner => $ability === 'read',
            Role::WebManager => $ability === 'read'
                || ($module === Module::Content && $ability === 'write'),
            Role::Staff => $this->staffModulePermission($module, $ability)
                || ($ability === 'read' && $this->staffModulePermission($module, 'write')),
            Role::Client => false,
            // A vendor account reaches its own portal and nothing else: it
            // holds no operational module, read or write (owner decision
            // 2026-11-09).
            Role::Vendor => false,
        };
    }
}
