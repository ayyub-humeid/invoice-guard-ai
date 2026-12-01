<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Only active contracts must have distinct start dates per vendor, so an
 * inactive contract can be replaced by one for the same period.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropUnique('contracts_vendor_from_unique');
        });

        DB::statement("CREATE UNIQUE INDEX contracts_vendor_from_unique ON contracts (vendor_id, valid_from) WHERE status = 'active'");
    }

    /** Fails if a replaced contract shares its start date; resolve those rows first. */
    public function down(): void
    {
        DB::statement('DROP INDEX contracts_vendor_from_unique');

        Schema::table('contracts', function (Blueprint $table) {
            $table->unique(['vendor_id', 'valid_from'], 'contracts_vendor_from_unique');
        });
    }
};
