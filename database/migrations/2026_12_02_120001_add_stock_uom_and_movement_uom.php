<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('stock_uom', 20)->nullable()->after('uom_conversions');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('movement_uom', 20)->nullable()->after('uom');
            $table->decimal('movement_qty', 12, 4)->nullable()->after('movement_uom');
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn(['movement_uom', 'movement_qty']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('stock_uom');
        });
    }
};
