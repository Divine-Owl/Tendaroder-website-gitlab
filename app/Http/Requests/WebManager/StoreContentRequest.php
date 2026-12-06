<?php

namespace App\Http\Requests\WebManager;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesContentFields;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The create form's payload (concept/pages/web-manager.md:104-117).
 *
 * The fields are the content form's own: the kind, the slug, the title,
 * the summary, the body, the article type, the linked event, the parent
 * page, the hero image, the two meta fields and the five English ones.
 *
 * The status and the author are **not** part of the payload: what the
 * Web Manager writes goes live at once (ruling R17), so the server sets
 * both and a crafted `status` or `penulis_id` is ignored.
 */
class StoreContentRequest extends FormRequest
{
    use HandlesContentFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms
     * must not overwrite each other's failures. The view resolves the
     * English companion from these keys, so a reworded Indonesian message
     * never drops the English line.
     */
    public const FAILURE_KEYS = 'content_store_failure_keys';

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
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.content.create');
    }
}
