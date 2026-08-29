<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Session 9 — Price Validation.
     *
     * invoice_lines already carries `expected_price` (contract price) and
     * `variance_amount`. Session 9's PriceValidationService needs an explicit,
     * unambiguous column for "the contract price that was actually compared
     * against on this line" so the Review Center can render
     * "Billed X / Contract Y / Overcharge Z" straight from the row.
     *
     * `resolved_price` is that value (int, minor units, nullable when no contract
     * price could be resolved). It is kept in sync with `expected_price`.
     */
    public function up(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->integer('resolved_price')->nullable()->after('expected_price');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropColumn('resolved_price');
        });
    }
};
