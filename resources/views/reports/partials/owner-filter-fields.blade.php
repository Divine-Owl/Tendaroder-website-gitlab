{{-- The Owner's report filters: the cutoff of the reading, and the filters
     the reading itself owns.

     The cutoff is the day the snapshots are read as of: the approvals made
     at or before it are the ones the screen shows. A value that is not a
     real day is no cutoff at all, so the screen always renders (the master
     plan's R19).

     Fields only: the shell owns the form and its two controls, so the same
     fields can be wrapped in another form without a nested `<form>`. --}}

<div>
    <label for="as_of" class="block text-[13px] uppercase tracking-[0.14em]">{{ tval($copy['as_of']) }}</label>
    <input
        id="as_of"
        type="date"
        name="as_of"
        value="{{ $asOf }}"
        class="mt-2 w-full rounded-none border border-hairline px-3 py-2 text-base focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
    >
</div>

@if ($report === 'event')
    {{-- The event report keeps the operational report's own filters: the
         status and the period. --}}
    @include('reports.partials.event-filter-fields')
@else
    {{-- The vendor and budgeting readings are narrowed by the event alone.
         A frozen reading cannot be narrowed by a live column: a category or
         a status renamed after the approval would filter the frozen row by
         a name the snapshot never carried
         (concept/pages/reports.md:56-61). --}}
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
@endif
