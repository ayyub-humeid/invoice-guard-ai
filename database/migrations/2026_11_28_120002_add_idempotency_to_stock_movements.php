<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 11 — Idempotent stock movements.
 *
 * Every stock_movement row has exactly one source (a goods_received_line id,
 * or in future a correction / adjustment). Making (source_type, source_id)
 * unique turns a double-submit of the same receipt into a no-op at the DB
 * level — the ReceivingService catches the UniqueConstraintViolation and
 * simply does nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_source_index');
            $table->unique(['source_type', 'source_id'], 'stock_movements_source_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropUnique('stock_movements_source_unique');
            $table->index(['source_type', 'source_id'], 'stock_movements_source_index');
        });
    }
};
