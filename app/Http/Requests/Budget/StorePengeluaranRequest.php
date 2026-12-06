<?php

namespace App\Http\Requests\Budget;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesPengeluaranFields;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

// The attribute names the screen a failed submit returns to, and the override
// below supplies the budget line it belongs to: the framework resolves this
// attribute without the route's `{budget}` parameter, so deleting the
// override turns every validation error into a URL-generation failure.
#[RedirectToRoute('budgets.pengeluaran.create')]
class StorePengeluaranRequest extends FormRequest
{
    use HandlesPengeluaranFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms must
     * not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'pengeluaran_create_failure_keys';

    /**
     * The bilingual copy of the failures the shared expenditure-field copy
     * does not carry, keyed by the stable rule key.
     *
     * Every rule an expenditure payload can fail is shared, so this screen
     * adds none; the map stays here so a request-specific rule has one
     * obvious home.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [];

    /**
     * Only an account that may write the budgeting module may record an
     * expenditure.
     *
     * The gate is called here, before the rules run, so a read-only account
     * gets a 403 instead of a validation error it could use to probe the form
     * — the POST route fails closed without a second check in the controller.
     */
    public function authorize(): bool
    {
        Gate::authorize('write-module', Module::Budgeting);

        return true;
    }

    /**
     * The rules an expenditure-creation payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->pengeluaranFieldRules();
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

        return array_merge($messages, $this->pengeluaranFieldMessages());
    }

    /**
     * Return a failed submission to the record screen of the line it belongs
     * to.
     *
     * The route carries the budget as a parameter, and the framework resolves
     * the declared route name without one, so the URL is built from the bound
     * budget here.
     */
    protected function getRedirectUrl(): string
    {
        return route('budgets.pengeluaran.create', $this->route('budget'));
    }
}
