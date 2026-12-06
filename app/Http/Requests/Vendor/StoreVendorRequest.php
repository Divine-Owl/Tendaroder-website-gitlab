<?php

namespace App\Http\Requests\Vendor;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesVendorFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreVendorRequest extends FormRequest
{
    use HandlesVendorFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms
     * must not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'vendor_create_failure_keys';

    /**
     * The bilingual copy of the failures the shared vendor-field copy does
     * not carry, keyed by the stable rule key.
     *
     * Every rule a vendor payload can fail is shared, so this screen adds
     * none; the map stays here so a request-specific rule has one obvious home.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [];

    /**
     * Only an account that may write the vendor module may create a vendor.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets a 403 instead of a validation error it could use to probe the form
     * — the POST route fails closed without a second check in the controller.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Vendor);

        return true;
    }

    /**
     * The rules a vendor-creation payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->vendorFieldRules();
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

        return array_merge($messages, $this->vendorFieldMessages());
    }

    /**
     * Return a failed submission to the create screen.
     *
     * The create route takes no parameter, so the framework's own resolution
     * is enough — no `getRedirectUrl()` override is needed here. A route with
     * parameters would need the override, so the next reader knows the shape
     * is deliberate.
     */
    protected function getRedirectUrl(): string
    {
        return route('vendors.create');
    }
}
