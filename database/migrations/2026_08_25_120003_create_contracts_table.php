<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Contract Headers
        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('contract_number')->index();
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->string('currency')->default('SAR');
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Prevent overlapping dates conceptually handled via app logic, 
            // but we can ensure a vendor can't have duplicate identical start dates
            $table->unique(['vendor_id', 'valid_from'], 'contracts_vendor_from_unique');
            // Contract numbers must be unique per vendor
            $table->unique(['vendor_id', 'contract_number'], 'contracts_vendor_number_unique');
        });

        // 2. Contract Lines (Items)
        Schema::create('contract_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->json('free_goods_rule')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // An item can only appear once per contract
            $table->unique(['contract_id', 'item_id'], 'contract_lines_contract_item_unique');
        });

        // 3. Contract Line Tiers (Pricing)
        Schema::create('contract_line_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_line_id')->constrained()->cascadeOnDelete();
            $table->integer('min_qty')->default(0);
            // Money stored as integer minor units (e.g. halalas, cents) — CLAUDE.md convention
            $table->integer('agreed_price');
            $table->timestamps();

            // A line can't have duplicate min_qty tiers
            $table->unique(['contract_line_id', 'min_qty'], 'contract_line_tiers_line_qty_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_line_tiers');
        Schema::dropIfExists('contract_lines');
        Schema::dropIfExists('contracts');
    }
};
