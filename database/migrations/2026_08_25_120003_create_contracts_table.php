<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            // Money stored as integer minor units (e.g. halalas, cents) — CLAUDE.md convention.
            $table->integer('agreed_price');
            // Per CLAUDE.md rule 4: effective-dated — always compare against invoice_date, not now().
            $table->date('valid_from');
            $table->date('valid_to')->nullable();   // null = open-ended
            $table->integer('qty_tier_min')->default(0); // minimum qty to qualify for this tier
            // e.g. {"buy": 10, "get": 1} — buy 10, get 1 free
            $table->json('free_goods_rule')->nullable();
            $table->timestamps();

            // Prevents duplicate contracts for the same vendor/item/date/tier combination.
            $table->unique(
                ['vendor_id', 'item_id', 'valid_from', 'qty_tier_min'],
                'contracts_vendor_item_from_tier_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
    }
};
