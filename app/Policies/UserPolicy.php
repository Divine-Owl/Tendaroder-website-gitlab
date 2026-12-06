<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    /**
     * Hanya Manager yang mengelola akun Staff.
     *
     * A Manager may open staff administration and manage Staff accounts only.
     * A target carrying any other role — another Manager, the Owner, a Client
     * or the Web Manager — sits outside the Manager's authority, so a crafted
     * payload cannot mint an account above the Manager's own level
     * (concept/02-roles-permissions.md, key rule 1).
     */
    public function manageStaff(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::Manager) {
            return false;
        }

        return $target === null || $target->role() === Role::Staff;
    }

    /**
     * Hanya Owner yang mengelola akun Manager.
     *
     * A target carrying any other role — the Owner's own account, a Staff
     * account, a Client or the Web Manager — sits outside the Owner's reach
     * on these routes, so a crafted URL cannot make the Owner revoke an
     * account that is not a Manager account.
     */
    public function manageManagers(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::Owner) {
            return false;
        }

        return $target === null || $target->role() === Role::Manager;
    }

    /**
     * Hanya Owner yang membuat dan mencabut akun Web Manager.
     *
     * A target carrying any other role — the Owner's own account, a Staff
     * account, a Client or a Manager account — sits outside the Owner's
     * reach on these routes, so a crafted URL cannot make the Owner revoke
     * an account that is not the Web Manager account. The ability itself
     * belongs to the Owner alone (concept/02-roles-permissions.md, key
     * rule 7).
     */
    public function manageWebManager(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::Owner) {
            return false;
        }

        return $target === null || $target->role() === Role::WebManager;
    }

    /**
     * Hanya Owner yang menyetujui anggaran, kerja sama, dan konten.
     */
    public function approve(User $actor): bool
    {
        return $actor->role() === Role::Owner;
    }

    /**
     * Hanya Web Manager yang mengelola platform.
     *
     * The platform — the media library, the site's content, the configuration,
     * the accounts and the maintenance — belongs to the technical role alone
     * (concept/02-roles-permissions.md, key rule 8; concept/pages/web-manager.md:17-44).
     *
     * The module gate answers a different question — "which ability?" — and a
     * Manager and a Marketing Staff account hold the content module's write,
     * so the platform boundary needs a rule of its own: a route that asks for
     * both gates refuses an account that holds the ability but is not the
     * platform role (ruling R23).
     */
    public function managePlatform(User $actor): bool
    {
        // The dev-review AIO flag deliberately lets a flagged account into the
        // platform console too (a recorded bend of the locked matrix for
        // review; off by default).
        return $actor->role() === Role::WebManager || $actor->is_aio;
    }

    /**
     * Hanya Web Manager yang mengelola akun Client, Staff, dan Manager.
     *
     * The technical role administers the platform's accounts: it lists them,
     * creates them, revokes, reactivates and resets them
     * (concept/pages/web-manager.md:119-129).
     *
     * A target carrying any other role — the Owner's own account or another
     * Web Manager account — sits outside the Web Manager's reach, so a
     * crafted URL cannot make it mint, revoke or reset an account above its
     * own kind. The ability itself belongs to the Web Manager alone
     * (concept/02-roles-permissions.md, key rule 7 and 8).
     */
    public function manageAccounts(User $actor, ?User $target = null): bool
    {
        if ($actor->role() !== Role::WebManager) {
            return false;
        }

        return $target === null
            || in_array($target->role(), [Role::Client, Role::Staff, Role::Manager], true);
    }
}
