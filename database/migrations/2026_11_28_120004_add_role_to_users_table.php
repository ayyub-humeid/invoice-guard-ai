<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 11 — minimal role flag per user.
 *
 * MVP has three functional roles: finance (approves), warehouse (receives),
 * procurement (approves and confirms matches). An admin bypasses the gates.
 * Multi-role per user is out of scope; one role per row is enough for now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // enum-ish check at the application layer (App\Enums\UserRole)
            $table->string('role', 20)->default('admin')->after('email');
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
