<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 14 — Batch
 *
 * A lightweight container for grouping related invoices so reviewers work in
 * context (weekly upload, vendor batch, shipment batch). Optional; existing
 * invoices (batch_id NULL) keep working as before.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('vendors')
                ->nullOnDelete();
            $table->string('status', 20)->default('open');
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('vendor_id');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
