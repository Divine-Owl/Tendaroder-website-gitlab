{{-- The audit log's filters: the actor, the entity, the action and the
     period (concept/08-reports-audit.md:104).

     The selects enumerate the whole closed vocabulary — all twelve actions
     and all seven entities — because a filter that hid `impor`, `ekspor` or
     `backup` would hide exactly the actions the exports' and the Web
     Manager's trails are made of.

     The actor select lists only the accounts that appear in the log: an
     account with no row is not a filter anyone can use.

     Fields only: the shell owns the form and its two controls, so the same
     fields can be wrapped in another form without a nested `<form>`. --}}

<div class="min-w-64">
    <label for="actor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</label>
    <select
        id="actor"
        name="actor"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        <option value="">Semua aktor / All actors</option>

        @foreach ($actors as $actor)
            <option value="{{ $actor->id }}" @selected($filters->actor !== null && (int) $filters->actor === (int) $actor->id)>
                #{{ $actor->id }} — {{ $actor->nama }} · {{ tval($roleLabels[$actor->peran->value]) }}
            </option>
        @endforeach
    </select>
</div>

<div class="min-w-64">
    <label for="entity" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Entity' : 'Entitas' }}</label>
    <select
        id="entity"
        name="entity"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        <option value="">Semua entitas / All entities</option>

        @foreach ($entityLabels as $value => $label)
            <option value="{{ $value }}" @selected($filters->entity === $value)>{{ tval($label) }}</option>
        @endforeach
    </select>
</div>

<div class="min-w-64">
    <label for="action" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</label>
    <select
        id="action"
        name="action"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        <option value="">Semua aksi / All actions</option>

        @foreach ($actionLabels as $value => $label)
            <option value="{{ $value }}" @selected($filters->action === $value)>{{ tval($label) }}</option>
        @endforeach
    </select>
</div>

<div>
    <label for="from" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'From' : 'Dari' }}</label>
    <input
        id="from"
        type="date"
        name="from"
        value="{{ $filters->from }}"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>

<div>
    <label for="to" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'To' : 'Sampai' }}</label>
    <input
        id="to"
        type="date"
        name="to"
        value="{{ $filters->to }}"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>
