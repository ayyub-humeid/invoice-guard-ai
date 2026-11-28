<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Session 11 — vendor on the GRN header + note.
 * Vendor is snapshotted onto the GRN so a vendor rename/merge does not change
 * historical receiving records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_received', function (Blueprint $table) {
            $table->foreignId('vendor_id')->nullable()->after('invoice_id')
                  ->constrained('vendors')->restrictOnDelete();
            $table->text('note')->nullable()->after('received_by');
        });
    }

    public function down(): void
    {
        Schema::table('goods_received', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vendor_id');
            $table->dropColumn('note');
        });
    }
};
