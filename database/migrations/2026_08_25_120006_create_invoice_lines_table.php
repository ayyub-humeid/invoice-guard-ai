<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            // Verbatim text extracted from the vendor's invoice — preserved for audit.
            $table->text('raw_item_text');
            // Nullable: item may not be resolved if AI/alias lookup fails.
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 12, 4);
            $table->string('uom', 20);               // as extracted — may differ from item.base_uom
            // All money as integer minor units — CLAUDE.md convention.
            $table->integer('billed_price');           // per base UOM after UOM conversion
            $table->integer('line_total');             // quantity * billed_price
            /**
             * AUTHORITATIVE status per CLAUDE.md rule 3.
             * Values: pending | matched | price_mismatch | uom_mismatch | not_found | approved | disputed
             * Invoice status is DERIVED from these line statuses via Invoice::syncStatusFromLines().
             */
            $table->string('status')->default('pending');
            $table->text('mismatch_reason')->nullable();
            $table->integer('expected_price')->nullable();  // from active contract, minor units
            $table->integer('variance_amount')->nullable(); // line_total − (quantity * expected_price); negative = overcharge
            $table->decimal('confidence', 5, 4)->default('1.0000'); // AI extraction confidence
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('item_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
