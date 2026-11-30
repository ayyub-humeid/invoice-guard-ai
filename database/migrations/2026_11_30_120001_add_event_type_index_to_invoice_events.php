<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The Review Center history lists decision events newest first. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_events', function (Blueprint $table) {
            $table->index(['event_type', 'created_at'], 'invoice_events_type_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_events', function (Blueprint $table) {
            $table->dropIndex('invoice_events_type_created_index');
        });
    }
};
