<?php

namespace App\Http\Requests\Concerns;

use App\Enums\VendorStatus;
use App\Models\Event;
use App\Models\EventVendor;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The event-vendor relation field rules and their bilingual copy, shared by
 * the two relation screens (create and edit).
 *
 * The add form and the edit form validate the same two fields and read the
 * result the same way — a relation carries no status from the payload, it is
 * always forced to Menunggu Persetujuan by the controller — so the whole field
 * half lives here and each request states only its own redirect and session key.
 * Keeping the shared half here means a field reworded for one screen can never
 * drift from the other.
 *
 * The logic lives here rather than in a service because it is request-bound:
 * the copy is read from the request's own failures.
 */
trait HandlesEventVendorFields
{
    /**
     * The bilingual copy of every relation-field failure, keyed by the stable
     * rule key. The Indonesian line is the one the validator shows; the
     * English line is the companion rendered beneath it.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const EVENT_VENDOR_FIELD_COPY = [
        'vendor_id.required' => ['id' => 'Vendor wajib dipilih', 'en' => 'The vendor is required'],
        'vendor_id.integer' => ['id' => 'Vendor tidak valid', 'en' => 'The vendor is not valid'],
        'vendor_id.exists' => ['id' => 'Vendor harus vendor aktif yang belum dihapus', 'en' => 'The vendor must be an active vendor that has not been deleted'],
        'kebutuhan_event_id.required' => ['id' => 'Kebutuhan event wajib dipilih', 'en' => 'The event need is required'],
        'kebutuhan_event_id.integer' => ['id' => 'Kebutuhan event tidak valid', 'en' => 'The event need is not valid'],
        'kebutuhan_event_id.exists' => ['id' => 'Kebutuhan event harus kebutuhan aktif dari event ini', 'en' => 'The event need must be a live need of this event'],
        'kebutuhan_event_id.unique' => ['id' => 'Vendor ini sudah terhubung ke kebutuhan itu', 'en' => 'This vendor is already linked to that need'],
    ];

    /**
     * The rules the relation fields must satisfy.
     *
     * `status_vendor` is absent on purpose: the payload can never carry a
     * status, and a server-side rule that accepted one would be a second door.
     * The controller forces it on create and on every edit (concept/06:58-59).
     *
     * @return array<string, list<mixed>>
     */
    protected function eventVendorFieldRules(Event $event): array
    {
        $current = $this->route('eventVendor');
        $currentVendorId = $current instanceof EventVendor ? $current->vendor_id : null;
        $currentRelationId = $current instanceof EventVendor ? $current->id : null;

        return [
            'vendor_id' => [
                'required',
                'integer',
                // The acceptance rule: an active, live vendor, or the vendor
                // this relation already names (concept/06-vendor-management.md:74).
                Rule::exists('vendors', 'id')->where(function ($query) use ($currentVendorId): void {
                    $query->where(function ($query): void {
                        $query->where('status_vendor', VendorStatus::Aktif->value)->whereNull('deleted_at');
                    });

                    // The relation's own vendor stays acceptable whatever its
                    // status: re-submitting it is not a new selection.
                    if ($currentVendorId !== null) {
                        $query->orWhere('id', $currentVendorId);
                    }
                }),
            ],
            'kebutuhan_event_id' => [
                'required',
                'integer',
                // Another event's need is not a resource of this route at all.
                Rule::exists('kebutuhan_events', 'id')->where('event_id', $event->id)->whereNull('deleted_at'),
                // One live relation per event + need + vendor; a deactivated one
                // does not block a re-link (the master plan's ruling).
                Rule::unique('event_vendors')
                    ->ignore($currentRelationId)
                    ->where(fn ($query) => $query->where('event_id', $event->id)
                        ->where('vendor_id', $this->input('vendor_id')))
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * The Indonesian half of the shared relation-field copy.
     *
     * @return array<string, string>
     */
    protected function eventVendorFieldMessages(): array
    {
        $messages = [];

        foreach (self::EVENT_VENDOR_FIELD_COPY as $key => $copy) {
            $messages[$key] = $copy['id'];
        }

        return $messages;
    }

    /**
     * The request's own copy merged with the shared relation-field copy.
     *
     * @param  array<string, array{id: string, en: string}>  $own
     * @return array<string, array{id: string, en: string}>
     */
    protected static function withEventVendorFieldCopy(array $own): array
    {
        return array_merge(self::EVENT_VENDOR_FIELD_COPY, $own);
    }

    /**
     * The English companion of every failed field, keyed by field name.
     *
     * The view renders these beneath the Indonesian lines; resolving them
     * from the stable rule keys means a reworded Indonesian message never
     * drops its English companion.
     *
     * @param  array<string, list<string>>  $failureKeys
     * @return array<string, list<string>>
     */
    public static function englishMessages(array $failureKeys): array
    {
        $copy = static::withEventVendorFieldCopy(static::COPY);
        $english = [];

        foreach ($failureKeys as $field => $keys) {
            foreach ($keys as $key) {
                if (isset($copy[$key]['en'])) {
                    $english[$field][] = $copy[$key]['en'];
                }
            }
        }

        return $english;
    }

    /**
     * Remember which rules failed, so the view can render the English
     * companion without comparing message strings.
     *
     * @param  array<string, list<string>>  $failureKeys
     */
    protected function flashFailureKeys(array $failureKeys): void
    {
        $this->session()->flash(static::FAILURE_KEYS, $failureKeys);
    }

    /**
     * Handle a failed validation attempt.
     *
     * @throws ValidationException
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->flashFailureKeys($this->failureKeys($validator));

        parent::failedValidation($validator);
    }

    /**
     * The stable keys of the rules that failed, keyed by field.
     *
     * @return array<string, list<string>>
     */
    private function failureKeys(Validator $validator): array
    {
        $keys = [];

        foreach ($validator->failed() as $field => $rules) {
            foreach (array_keys($rules) as $rule) {
                $keys[$field][] = $this->copyKey($field, $rule);
            }
        }

        return $keys;
    }

    /**
     * The copy key of a failed field.
     *
     * Every relation rule reports itself by its rule name — a string rule by
     * its studly name (`Required`, `Integer`), an object rule by its class
     * short name — so the key is the field plus that name in snake case, the
     * shape the validator's own message lookup uses.
     */
    private function copyKey(string $field, mixed $rule): string
    {
        return $field.'.'.Str::snake(class_basename($rule));
    }
}
