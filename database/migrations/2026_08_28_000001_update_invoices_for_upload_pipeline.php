<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Upload-first flow: these fields come from AI extraction, not upload.
            $table->string('invoice_number')->nullable()->change();
            $table->date('invoice_date')->nullable()->change();
            $table->integer('total_amount')->default(0)->change();

            // Display name for the uploaded file before AI extraction resolves vendor/number.
            $table->string('original_filename')->nullable()->after('file_hash');

            // Update default status for the new pipeline.
            $table->string('status')->default('uploaded')->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_number')->nullable(false)->change();
            $table->date('invoice_date')->nullable(false)->change();
            $table->integer('total_amount')->change();
            $table->dropColumn('original_filename');
            $table->string('status')->default('pending')->change();
        });
    }
};
