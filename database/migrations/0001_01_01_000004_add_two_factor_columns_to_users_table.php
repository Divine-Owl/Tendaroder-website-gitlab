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
        // The two-factor columns of the Web Manager account
        // (concept/03-account-system.md — "Akun Web Manager wajib 2FA").
        //
        // The secret is stored encrypted by the model's `encrypted` cast; the
        // column itself holds nothing but ciphertext. The confirmation
        // timestamp records that the Web Manager has proved it can generate
        // a code — the enrolment is not complete before that.
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_confirmed_at']);
        });
    }
};
