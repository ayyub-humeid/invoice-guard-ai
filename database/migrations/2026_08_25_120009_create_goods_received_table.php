<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * GRN (Goods Received Note) records — immutable once posted.
         * Per CLAUDE.md rule 8: nothing posts to the stock ledger without human approval in MVP.
         * Per CLAUDE.md rule 2: Invoice != Goods Received. Stock changes only on GRN posting.
         * No updated_at — records are immutable.
         */
        Schema::create('goods_received', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            // Legacy per-line columns (pre-Session-11). Receipts now use the
            // header + goods_received_lines model; these fields stay nullable
            // for backwards compatibility and will be dropped once nothing reads them.
            $table->foreignId('invoice_line_id')->nullable()->constrained('invoice_lines')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 12, 4)->nullable();
            $table->string('uom', 20)->nullable();
            $table->timestamp('received_at');
            // Per CLAUDE.md rule 8: strictly requires a human actor.
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            // No updated_at — GRN records are immutable once posted.
            $table->timestamp('created_at')->useCurrent();

            $table->index('invoice_id');
            $table->index('invoice_line_id');
            $table->index('item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_received');
    }
};
