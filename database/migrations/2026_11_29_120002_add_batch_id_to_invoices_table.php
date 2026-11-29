<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 14 — add batch_id to invoices.
 *
 * Nullable so existing invoices stay unchanged. ON DELETE SET NULL so removing
 * a batch never destroys invoices (financial records must survive container
 * deletions).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('batch_id')
                ->nullable()
                ->after('vendor_id')
                ->constrained('batches')
                ->nullOnDelete();

            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropIndex(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }
};
