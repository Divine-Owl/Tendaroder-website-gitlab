<?php

namespace App\Http\Requests\Vendor;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesEventVendorFields;
use App\Models\Event;
use App\Models\EventVendor;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

// The attribute names the screen a failed submit returns to, and the override
// below supplies the event and the relation it belongs to: the framework
// resolves this attribute without the route's `{event}` and `{eventVendor}`
// parameters, so deleting the override turns every validation error into a
// URL-generation failure.
#[RedirectToRoute('events.vendor.edit')]
class UpdateEventVendorRequest extends FormRequest
{
    use HandlesEventVendorFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the create screen's: the two forms
     * must not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'event_vendor_edit_failure_keys';

    /**
     * The bilingual copy of the failures the shared relation-field copy does
     * not carry, keyed by the stable rule key.
     *
     * Every rule a relation payload can fail is shared, so this screen adds
     * none; the map stays here so a request-specific rule has one obvious home.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [];

    /**
     * Only an account that may write the vendor module may edit a relation.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets a 403 instead of a validation error it could use to probe the form
     * — the POST route fails closed without a second check in the controller.
     *
     * The relation is a resource of exactly one event, and that question is
     * asked here too: a crafted URL pairing this event with another event's
     * relation names a resource that does not exist inside this parent, so it
     * is refused with 404. The check belongs before the rules, because a
     * validation error would answer 302 — a different answer for a row that
     * is not there, and one that tells the reader the row exists somewhere
     * else.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Vendor);

        $event = $this->route('event');
        $relation = $this->route('eventVendor');

        if ($relation instanceof EventVendor
            && $event instanceof Event
            && $relation->event_id !== $event->id) {
            abort(404);
        }

        return true;
    }

    /**
     * The rules a relation-edit payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->eventVendorFieldRules($this->route('event'));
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

        return array_merge($messages, $this->eventVendorFieldMessages());
    }

    /**
     * Return a failed submission to the edit screen of the relation.
     *
     * The route carries the event and the relation as parameters, and the
     * framework resolves the declared route name without them, so the URL is
     * built from the bound models here.
     */
    protected function getRedirectUrl(): string
    {
        return route('events.vendor.edit', [$this->route('event'), $this->route('eventVendor')]);
    }
}
