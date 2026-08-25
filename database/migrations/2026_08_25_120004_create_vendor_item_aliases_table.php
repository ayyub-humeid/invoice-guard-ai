<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_item_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            // Verbatim text as it appears on the vendor's invoice (before normalisation).
            $table->text('raw_text');
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            // AI confidence for this mapping; 1.0000 = manually confirmed.
            $table->decimal('confidence', 5, 4)->default('1.0000');
            $table->timestamps();

            // Postgres supports unique indexes on TEXT columns (unlike MySQL).
            $table->unique(['vendor_id', 'raw_text'], 'vendor_item_aliases_vendor_raw_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_item_aliases');
    }
};
