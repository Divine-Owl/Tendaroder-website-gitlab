<?php

namespace App\Http\Requests\Event;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesKebutuhanFields;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

// The attribute names the screen a failed submit returns to, and the override
// below supplies the event and the need it belongs to: the framework resolves
// this attribute without the route's `{event}` and `{kebutuhan}` parameters,
// so deleting the override turns every validation error into a URL-generation
// failure.
#[RedirectToRoute('events.kebutuhan.edit')]
class UpdateKebutuhanRequest extends FormRequest
{
    use HandlesKebutuhanFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the creation screen's: the two forms
     * must not overwrite each other's failures.
     */
    public const FAILURE_KEYS = 'kebutuhan_edit_failure_keys';

    /**
     * The bilingual copy of the failures the shared need-field copy does not
     * carry, keyed by the stable rule key.
     *
     * Every rule a need payload can fail is shared, so this screen adds none;
     * the map stays here so a request-specific rule has one obvious home.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [];

    /**
     * Only an account that may write the event module may edit a need.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets a 403 instead of a validation error it could use to probe the form
     * — the POST route fails closed without a second check in the controller.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Event);

        return true;
    }

    /**
     * The rules an edit payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->kebutuhanFieldRules();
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

        return array_merge($messages, $this->kebutuhanFieldMessages());
    }

    /**
     * Return a failed submission to the edit screen it belongs to.
     *
     * The route carries both the event and the need as parameters, and the
     * framework resolves the declared route name without either, so the URL is
     * built from the bound pair here.
     */
    protected function getRedirectUrl(): string
    {
        return route('events.kebutuhan.edit', [$this->route('event'), $this->route('kebutuhan')]);
    }
}
