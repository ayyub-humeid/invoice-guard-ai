<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Nullable: vendor may be unknown until AI extraction + alias lookup resolves it.
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_number');
            $table->date('invoice_date');
            $table->string('currency', 3)->default('SAR');
            // All money as integer minor units — CLAUDE.md convention.
            $table->integer('total_amount');              // sum of invoice_lines.line_total
            $table->integer('total_variance')->default(0); // sum of invoice_lines.variance_amount
            $table->string('file_path');
            $table->string('file_hash', 64)->unique();   // SHA-256 for duplicate file detection
            // Self-referential FK — points to the canonical invoice this is a duplicate of.
            $table->foreignId('duplicate_of')->nullable()->constrained('invoices')->nullOnDelete();
            /**
             * DENORMALIZED status — derived from invoice_lines.status per CLAUDE.md rule 3.
             * Do NOT update this column directly. Use Invoice::syncStatusFromLines().
             * Values: pending | processing | matched | mismatched | approved | rejected | duplicate
             */
            $table->string('status')->default('pending');
            $table->jsonb('raw_ai_response')->nullable(); // full structured output from the AI job
            $table->timestamps();

            $table->index('vendor_id');
            $table->index('status');
            $table->index('invoice_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
