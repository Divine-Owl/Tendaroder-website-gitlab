<?php

use App\Enums\EventVendorStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // spec schema — concept/09-data-model.md (Event_Vendor)
        Schema::create('event_vendors', function (Blueprint $table) {
            $table->id();
            // The three keys restrict rather than cascade: no route hard-deletes
            // an event, a need or a vendor, so a cascade would only ever fire by
            // mistake — and it would take the relation row, and with it the
            // audit trail's referent, down too.
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->foreignId('kebutuhan_event_id')->constrained('kebutuhan_events');
            // The relation's own three-state vocabulary — not the vendor's.
            $table->enum('status_vendor', EventVendorStatus::cases())
                ->default(EventVendorStatus::MenungguPersetujuan->value)
                ->index();
            // The Owner's optional reason for refusing the cooperation
            // (concept/06-vendor-management.md:61).
            $table->text('alasan_penolakan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_vendors');
    }
};
