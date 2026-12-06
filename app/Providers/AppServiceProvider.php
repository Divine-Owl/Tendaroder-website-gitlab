<?php

namespace App\Providers;

use App\Enums\Module;
use App\Enums\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);

        // The four gate names and the four policy methods are two names for the
        // same abilities, so each gate delegates to its policy method and every
        // rule has exactly one implementation.
        Gate::define('manage-staff', [UserPolicy::class, 'manageStaff']);
        Gate::define('manage-managers', [UserPolicy::class, 'manageManagers']);
        Gate::define('manage-web-manager', [UserPolicy::class, 'manageWebManager']);
        Gate::define('approve', [UserPolicy::class, 'approve']);

        // The operational modules answer read and write through one method,
        // `User::moduleCapability()`, so the gate names are two spellings of
        // that capability and a rule change lands in exactly one place. The
        // module is an argument because the permission is per module.
        Gate::define('read-module', fn (User $user, Module $module): bool => $user->moduleCapability($module, 'read'));
        Gate::define('write-module', fn (User $user, Module $module): bool => $user->moduleCapability($module, 'write'));

        // The catalogue's structure — its categories, and the items filed
        // under them — belongs to the Manager. A vendor files its own items
        // from its portal, but the list they are filed under is the Manager's
        // (owner decision 2026-11-09).
        Gate::define('manage-catalog', fn (User $user): bool => $user->role() === Role::Manager);

        // The site's legal documents (terms, privacy, license) are the
        // business's own: the Owner or the Manager writes them, and no other
        // role may (owner decision 2026-11-09).
        Gate::define('manage-legal', fn (User $user): bool => in_array(
            $user->role(),
            [Role::Owner, Role::Manager],
            true,
        ));
    }
}
