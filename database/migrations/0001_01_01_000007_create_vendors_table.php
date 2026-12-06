<?php

use App\Enums\VendorStatus;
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
        // spec schema — concept/09-data-model.md (Vendor)
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('nama_vendor');
            $table->string('jenis_vendor');
            $table->text('alamat')->nullable();
            $table->string('kontak')->nullable();
            // The status filter is the one predicate worth an index: the
            // register's search is a leading-wildcard LIKE, which no index can
            // serve, and the register is small. The primary key serves the rest.
            $table->enum('status_vendor', VendorStatus::cases())
                ->default(VendorStatus::Aktif->value)
                ->index();
            // A vendor is soft-deleted so old records keep pointing at it
            // (concept/06-vendor-management.md:74).
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
