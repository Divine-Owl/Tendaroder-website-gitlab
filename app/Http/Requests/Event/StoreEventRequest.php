<?php

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesEventFields;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

// The attribute names the screen a failed submit returns to. The create route
// carries no parameter, so the framework's own resolution is enough and no
// `getRedirectUrl()` override is needed.
#[RedirectToRoute('events.create')]
class StoreEventRequest extends FormRequest
{
    use HandlesEventFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms
     * must not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'event_create_failure_keys';

    /**
     * The bilingual copy of the failure the shared event-field copy does not
     * carry, keyed by the stable rule key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [
        'status_event.in' => ['id' => 'Event baru selalu berstatus Direncanakan', 'en' => 'A new event is always planned'],
    ];

    /**
     * Only an account that may write the event module may create an event.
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
     * The rules a creation payload must satisfy.
     *
     * A new event is always planned: the status rule accepts only
     * `Direncanakan`, so a crafted payload carrying another state is refused,
     * never silently ignored. The shared field rules are one implementation,
     * never a drifting copy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->eventFieldRules(),
            'status_event' => ['nullable', Rule::in([EventStatus::Direncanakan->value])],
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
}
