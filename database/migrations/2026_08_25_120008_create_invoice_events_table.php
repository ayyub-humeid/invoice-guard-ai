<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /**
         * Append-only audit log per CLAUDE.md rule 7.
         * Every invoice state transition MUST insert a row here.
         * No updated_at — records are immutable.
         */
        Schema::create('invoice_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            // Nullable: system-generated events (AI job, automated matching) have no human actor.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type');         // e.g. submitted, ai_extracted, approved, rejected
            $table->string('from_status')->nullable();
            $table->string('to_status')->nullable();
            $table->json('metadata')->nullable();  // arbitrary payload for context
            // No updated_at — append-only audit log.
            $table->timestamp('created_at')->useCurrent();

            $table->index('invoice_id');
            $table->index('actor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_events');
    }
};
