<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Receiving safeguards: one receipt per submitted form, quantities kept exact in
 * base units, and the exact cost of each stock movement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_received', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable()->unique();
        });

        Schema::table('goods_received_lines', function (Blueprint $table) {
            // Loose base units delivered on top of the whole line units.
            $table->decimal('received_loose', 12, 4)->default(0);
            $table->decimal('damaged_loose', 12, 4)->default(0);
            $table->decimal('received_base', 12, 4)->default(0);
        });

        DB::statement('UPDATE goods_received_lines SET received_base = received_qty * factor');

        Schema::table('stock_movements', function (Blueprint $table) {
            // Minor units for the whole movement; null on rows posted before this column.
            $table->bigInteger('total_cost')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('total_cost');
        });

        Schema::table('goods_received_lines', function (Blueprint $table) {
            $table->dropColumn(['received_loose', 'damaged_loose', 'received_base']);
        });

        Schema::table('goods_received', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
