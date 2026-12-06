<?php

namespace App\Http\Requests\Budget;

use App\Enums\Module;
use App\Http\Requests\Concerns\HandlesBudgetFields;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

// The attribute names the screen a failed submit returns to. The route
// carries no parameter, so the framework resolves it as it is and the
// override below keeps the two requests symmetric.
#[RedirectToRoute('budgets.create')]
class StoreBudgetRequest extends FormRequest
{
    use HandlesBudgetFields;

    /**
     * The session key holding the stable keys of the failed rules.
     *
     * It is this screen's own key, never the edit screen's: the two forms must
     * not overwrite each other's failures. The view resolves the English
     * companion from these keys, so a reworded Indonesian message never drops
     * the English line.
     */
    public const FAILURE_KEYS = 'budget_create_failure_keys';

    /**
     * The bilingual copy of the failures the shared budget-field copy does not
     * carry, keyed by the stable rule key.
     *
     * Every rule a budget payload can fail is shared, so this screen adds
     * none; the map stays here so a request-specific rule has one obvious
     * home.
     *
     * @var array<string, array{id: string, en: string}>
     */
    public const COPY = [];

    /**
     * Only an account that may write the budgeting module may add a budget.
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
     * The rules a budget-creation payload must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->budgetFieldRules();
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

        return array_merge($messages, $this->budgetFieldMessages());
    }

    /**
     * Return a failed submission to the add screen.
     *
     * The route carries no parameter, so the URL is the declared route name
     * itself.
     */
    protected function getRedirectUrl(): string
    {
        return route('budgets.create');
    }
}
