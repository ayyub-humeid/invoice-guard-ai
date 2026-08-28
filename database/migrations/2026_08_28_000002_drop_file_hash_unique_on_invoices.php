<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * file_hash must allow duplicates for the duplicate-suspect workflow.
     * The original migration had ->unique() on file_hash, but the upload service
     * intentionally creates a new invoice with duplicate_of set when the hash matches.
     */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['file_hash']);
            $table->index('file_hash'); // keep an index for fast lookups
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['file_hash']);
            $table->unique('file_hash');
        });
    }
};
