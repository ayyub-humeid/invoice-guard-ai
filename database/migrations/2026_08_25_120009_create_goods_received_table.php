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
            $table->foreignId('invoice_line_id')->constrained('invoice_lines')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 4);
            $table->string('uom', 20);
            $table->timestamp('received_at');
            // Nullable for future system-generated GRNs; MVP always requires a human actor.
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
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
