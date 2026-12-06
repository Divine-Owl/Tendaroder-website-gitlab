<?php

use App\Enums\KonfirmasiVendor;
use App\Enums\Role;
use App\Models\AuditLog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vendors become users (owner decision 2026-11-09).
     *
     * Two facts are added: the account points at its vendor record
     * (`users.vendor_id`), and the assignment carries the vendor's own answer
     * *beside* the staff/owner decision — never in place of it.
     *
     * The two closed vocabularies the new values land in (`users.peran`,
     * `audit_logs.entity`) are widened on the drivers that store them as a
     * database enum, so an existing database accepts a vendor account and an
     * `event_vendor` audit row exactly as a fresh one does. On SQLite the
     * columns are plain strings and there is nothing to widen.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            // A vendor account belongs to exactly one vendor record. The
            // record's deletion nulls the pointer rather than taking the
            // account down: the login stays, its vendor link does not — and
            // the vendor portal refuses an account with no vendor anyway.
            $table->foreignId('vendor_id')
                ->nullable()
                ->after('is_aio')
                ->constrained('vendors')
                ->nullOnDelete();
        });

        Schema::table('event_vendors', function (Blueprint $table): void {
            // The vendor's own three-state answer. Nullable, so a row created
            // before this migration reads as "not answered yet"; the default
            // keeps every new row in the same state.
            $table->enum('konfirmasi', KonfirmasiVendor::cases())
                ->nullable()
                ->default(KonfirmasiVendor::Menunggu->value)
                ->after('alasan_penolakan');
            // The vendor's own note, written when it declines. Never the
            // staff-facing `alasan_penolakan`: the two are different voices.
            $table->text('catatan_vendor')->nullable()->after('konfirmasi');
            // When the vendor answered.
            $table->timestamp('dikonfirmasi_pada')->nullable()->after('catatan_vendor');
            // When the vendor last opened the portal: a null value is a new
            // assignment, and it drives the "Baru" badge for one page load.
            $table->timestamp('vendor_seen_at')->nullable()->after('dikonfirmasi_pada');
        });

        $this->widenEnum('users', 'peran', array_map(fn (Role $role): string => $role->value, Role::cases()));
        $this->widenEnum('audit_logs', 'entity', AuditLog::ENTITIES);
    }

    /**
     * Reverse the migrations.
     *
     * The two enums are deliberately left widened: a narrowed enum fails on
     * any row that already carries the removed value, and a rollback must
     * never destroy a vendor account's role to reclaim a column definition.
     */
    public function down(): void
    {
        Schema::table('event_vendors', function (Blueprint $table): void {
            $table->dropColumn(['konfirmasi', 'catatan_vendor', 'dikonfirmasi_pada', 'vendor_seen_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('vendor_id');
        });
    }

    /**
     * Add the missing values to a database-level enum column, in place.
     *
     * A fresh database already carries every value (the creating migrations
     * build the enum from the same PHP cases), so this is a no-op there.
     *
     * @param  list<string>  $values
     */
    private function widenEnum(string $table, string $column, array $values): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $list = implode(', ', array_map(
            fn (string $value): string => "'".str_replace("'", "''", $value)."'",
            $values,
        ));

        DB::statement(sprintf('ALTER TABLE `%s` MODIFY `%s` ENUM(%s) NOT NULL', $table, $column, $list));
    }
};
