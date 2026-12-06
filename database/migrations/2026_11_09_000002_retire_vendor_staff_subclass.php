<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retire the Staff "Vendor" sub-class (owner decision 2026-11-09).
 *
 * Vendors hold their own accounts now, so an employee sub-class named after
 * them was a duplicate: the person who coordinates vendors is an internal
 * operator and can be granted the Vendor module by the Manager without a
 * dedicated label.
 *
 * The row cannot be deleted. `audit_logs.actor_id` references it, and the log
 * is append-only by design — so any account still carrying the sub-class is
 * cleared of it (it keeps its permissions and its history) rather than removed.
 * Deactivating those accounts is an operational act, not a schema one.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Clear the value before narrowing the column: MySQL truncates or
        // errors on a row that no longer matches the enum.
        DB::table('users')
            ->where('sub_kelas_staff', 'vendor')
            ->update(['sub_kelas_staff' => null]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY sub_kelas_staff ENUM('admin_event','keuangan','marketing') NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY sub_kelas_staff ENUM('admin_event','keuangan','vendor','marketing') NULL");
        }

        // No data is restored: which account was a Vendor coordinator is not
        // recoverable from the narrowed column, and guessing would invent a
        // job title nobody assigned.
    }
};
