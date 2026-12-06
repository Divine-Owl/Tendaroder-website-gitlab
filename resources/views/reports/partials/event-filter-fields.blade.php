{{-- The event report's filter fields.

     Fields only: the shell owns the form and its two controls, so the same
     fields can be wrapped in another form without a nested `<form>`. --}}

<div class="min-w-56">
    <label for="status" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event status' : 'Status' }}</label>
    <select
        id="status"
        name="status"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        {{-- One empty option carries both languages: the house pairs every
             Indonesian term with its English counterpart. --}}
        <option value="">Semua status / All statuses</option>
        @foreach (\App\Enums\EventStatus::cases() as $option)
            <option value="{{ $option->value }}" @selected($filters->status === $option)>{{ tval($option->label()) }}</option>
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
