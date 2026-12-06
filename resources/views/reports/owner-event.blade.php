{{-- The Owner's event report: the live reading, and the line that says so.

     An event is never frozen — `Approval_Snapshot.entity_type` holds
     `budget`, `event_vendor` and `content` only — so this reading is the
     live one, and the screen says it in one bilingual line so no reader
     thinks a snapshot is missing (concept/09-data-model.md:184-204). --}}

<section class="mt-8" aria-label="{{ $copy['event_live_section']['id'] }} / {{ $copy['event_live_section']['en'] }}">
    <p class="text-base text-ink-70">{{ tval($copy['event_live']) }}</p>
</section>

@include('reports.event')
