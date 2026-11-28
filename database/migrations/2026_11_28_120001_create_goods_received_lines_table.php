<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 11 — Receiving (physical arrivals).
 *
 * One goods_received row is the header for a delivery; one goods_received_line
 * per invoice line received in that delivery. Several receipts can post against
 * the same invoice (partial deliveries), so the (goods_received_id, invoice_line_id)
 * pair is unique per receipt but the invoice line can appear many times across
 * receipts.
 *
 * Accepted base units (accepted_qty * factor) are the ONLY value that reaches
 * stock_movements. Damaged units are recorded but never post to stock.
 * The receiving ledger is append-only (no updated_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_received_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_received_id')->constrained('goods_received')->cascadeOnDelete();
            $table->foreignId('invoice_line_id')->constrained('invoice_lines')->restrictOnDelete();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();

            // Received / damaged / accepted all in the invoice line's UOM.
            $table->decimal('received_qty', 12, 4);
            $table->decimal('damaged_qty', 12, 4)->default(0);
            $table->decimal('accepted_qty', 12, 4);  // = received - damaged
            $table->string('uom', 20);

            // Snapshot of the UOM factor used at receipt time; stock reads this,
            // not the current items.uom_conversions, so historical movements stay
            // correct when conversions are edited.
            $table->decimal('factor', 12, 4);
            $table->decimal('accepted_base', 12, 4);  // = accepted_qty * factor

            $table->text('note')->nullable();

            // Append-only.
            $table->timestamp('created_at')->useCurrent();

            // One receipt line per invoice-line per delivery.
            $table->unique(['goods_received_id', 'invoice_line_id']);
            $table->index('invoice_line_id');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_received_lines');
    }
};
