<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesContentFields;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The edit form's payload (concept/pages/web-manager.md:104-117).
 *
 * The fields are the content form's own — the same fields the create form
 * validates — so the two screens can never drift apart. The row being
 * edited is the one difference the rules carry: its slug is its own, and
 * its case study is its own.
 *
 * The status is not part of the payload: a published row stays published
 * (ruling R17), and a crafted `status` is ignored.
 */
class UpdateContentRequest extends FormRequest
{
    use HandlesContentFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the create screen's: the two
     * forms must not overwrite each other's failures.
     */
    public const FAILURE_KEYS = 'content_update_failure_keys';

    /**
     * Only the platform role may write, and only with the content module's
     * write.
     *
     * The two gates are called here, before the rules run, so an account
     * that holds the ability but is not the platform role gets a 403
     * instead of a validation error it could use to probe the form. The
     * controller calls the same gates again, so every mutating route
     * authorises before it acts.
     */
    public function authorize(): bool
    {
        Gate::authorize('managePlatform', User::class);
        Gate::authorize('write-module', Module::Content);

        return true;
    }

    /**
     * The screen a failed submit returns to.
     *
     * The edit route carries the content row, so the framework's own
     * resolution — which knows the route but not its parameter — cannot
     * answer here.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.content.edit', $this->route('konten'));
    }
}
