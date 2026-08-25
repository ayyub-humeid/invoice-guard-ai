<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * APPEND-ONLY table — no updated_at column per CLAUDE.md rule 1.
         * Stock balance is NEVER stored. Derive by: SELECT SUM(qty_delta) FROM stock_movements WHERE item_id = ?.
         * NEVER add a quantity_on_hand column here or anywhere else.
         */
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            // Positive = inbound, negative = outbound / correction.
            $table->decimal('qty_delta', 12, 4);
            $table->string('uom', 20);
            // Polymorphic source — allows GoodsReceived, ManualAdjustment, etc. without schema changes.
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->integer('unit_cost');              // minor units per base UOM at time of movement
            $table->timestamp('occurred_at');          // business time (may differ from created_at)
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            // No updated_at — records are immutable once inserted.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['source_type', 'source_id'], 'stock_movements_source_index');
            $table->index('item_id');
            $table->index('occurred_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
