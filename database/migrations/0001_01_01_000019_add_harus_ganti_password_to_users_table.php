<?php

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
        // The temporary first password (concept/pages/web-manager.md:123): the
        // account must replace it at its first sign-in. The column is
        // additive — the create-users migration is never edited.
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('harus_ganti_password')->default(false)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('harus_ganti_password');
        });
    }
};
