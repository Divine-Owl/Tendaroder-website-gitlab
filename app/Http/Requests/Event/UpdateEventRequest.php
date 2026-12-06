<?php

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesEventFields;
use App\Models\Event;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

// The attribute names the screen a failed submit returns to, and the override
// below supplies the event it belongs to: the framework resolves this
// attribute without the route's `{event}` parameter, so deleting the override
// turns every validation error into a URL-generation failure.
#[RedirectToRoute('events.edit')]
class UpdateEventRequest extends FormRequest
{
    use HandlesEventFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the creation screen's: the two forms
     * must not overwrite each other's failures.
     */
    public const FAILURE_KEYS = 'event_edit_failure_keys';

    /**
     * The bilingual copy of the failures the shared event-field copy does not
     * carry, keyed by the stable rule key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'status_event.required' => ['id' => 'Status event wajib diisi', 'en' => 'The event status is required'],
        'status_event.in' => ['id' => 'Status event tidak dapat berpindah ke status tersebut', 'en' => 'The event status cannot move to that state'],
    ];

    /**
     * Only an account that may write the event module may edit an event.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets a 403 instead of a validation error it could use to probe the
     * form. This method is the route's own authorisation: it runs before the
     * controller body, so the POST route fails closed without a second check.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Event);

        return true;
    }

    /**
     * The rules an edit payload must satisfy.
     *
     * The status may only be the event's current state — which means "no
     * change" — or one of its legal successors, so a crafted payload cannot
     * skip a state: the server, not the form, is the authority. The shared
     * field rules are one implementation, never a drifting copy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->eventFieldRules(),
            'status_event' => ['required', Rule::in($this->legalStatuses())],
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

        return array_merge($messages, $this->eventFieldMessages());
    }

    /**
     * Return a failed submission to the edit form of the event it belongs to.
     *
     * The route carries the event as a parameter, and the framework resolves
     * the declared route name without one, so the URL is built from the bound
     * event here.
     */
    protected function getRedirectUrl(): string
    {
        return route('events.edit', $this->route('event'));
    }

    /**
     * The states the status field may hold.
     *
     * The event's current state, which means "no change", plus the states the
     * workflow allows next. The rule is read from `EventStatus::nextStates()`
     * — the single home of the transition matrix — never a second copy of it.
     *
     * @return list<string>
     */
    private function legalStatuses(): array
    {
        $event = $this->route('event');

        if (! $event instanceof Event) {
            // The route always binds an event; an unexpected shape closes the
            // rule rather than opening it.
            return [];
        }

        return array_map(
            static fn (EventStatus $status): string => $status->value,
            [$event->status_event, ...$event->status_event->nextStates()],
        );
    }
}
