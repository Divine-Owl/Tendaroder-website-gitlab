<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A dev-review "all-in-one" flag: an account that is allowed through the
     * two normally-role-gated surfaces (/dashboard and /admin) in addition to
     * its own role. Deliberately per-user and off by default — it is a
     * deliberate, recorded bend of the locked permission matrix for review,
     * never a global backdoor.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_aio')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_aio');
        });
    }
};
