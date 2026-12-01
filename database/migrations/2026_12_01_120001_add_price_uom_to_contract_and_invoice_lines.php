<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The unit a contract price is agreed in (carton, sack...). Null means the
 * item's base unit, so existing contracts and priced lines keep their meaning.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_lines', function (Blueprint $table) {
            $table->string('price_uom', 20)->nullable()->after('item_id');
        });

        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->string('price_uom', 20)->nullable()->after('resolved_price');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_lines', function (Blueprint $table) {
            $table->dropColumn('price_uom');
        });

        Schema::table('contract_lines', function (Blueprint $table) {
            $table->dropColumn('price_uom');
        });
    }
};
