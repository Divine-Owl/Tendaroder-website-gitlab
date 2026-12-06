{{-- The vendor report's filter fields.

     Fields only: the shell owns the form and its two controls, so the same
     fields can be wrapped in another form without a nested `<form>`. --}}

<div class="min-w-64">
    <label for="jenis" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Service type' : 'Jenis Layanan' }}</label>
    <input
        id="jenis"
        type="text"
        name="jenis"
        value="{{ $filters->jenis }}"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>

<div class="min-w-56">
    <label for="status_vendor" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Vendor status' : 'Status' }}</label>
    <select
        id="status_vendor"
        name="status_vendor"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        {{-- One empty option carries both languages: the house pairs every
             Indonesian term with its English counterpart. --}}
        <option value="">Semua status / All statuses</option>
        @foreach (\App\Enums\VendorStatus::cases() as $option)
            <option value="{{ $option->value }}" @selected($filters->status_vendor === $option)>{{ tval($option->label()) }}</option>
        @endforeach
    </select>
</div>

<div class="min-w-64">
    <label for="event" class="block text-[13px] uppercase tracking-[0.14em]">{{ $locale === 'en' ? 'Event filter' : 'Event' }}</label>
    <select
        id="event"
        name="event"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
        {{-- One empty option carries both languages: the house pairs every
             Indonesian term with its English counterpart. --}}
        <option value="">Semua event / All events</option>
        @foreach ($eventOptions as $event)
            {{-- The events are listed by name: an id typed by hand is not a
                 filter anyone can use. --}}
            <option value="{{ $event->id }}" @selected($filters->event === $event->id)>#{{ $event->id }} — {{ $event->nama_event }}</option>
        @endforeach
    </select>
</div>
