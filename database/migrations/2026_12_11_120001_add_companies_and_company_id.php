<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Several companies share one installation: every business row carries company_id.
 * Existing rows are moved into one default company. Users also lose the 'admin'
 * role default, so no account can become admin by omission.
 */
return new class extends Migration
{
    private const TABLES = [
        'users', 'vendors', 'items', 'contracts', 'contract_lines', 'contract_line_tiers',
        'vendor_item_aliases', 'batches', 'invoices', 'invoice_lines', 'invoice_events',
        'goods_received', 'goods_received_lines', 'stock_movements',
    ];

    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        $hasData = collect(self::TABLES)->contains(fn (string $table) => DB::table($table)->exists());

        $defaultId = $hasData
            ? DB::table('companies')->insertGetId(['name' => 'Default company', 'created_at' => now(), 'updated_at' => now()])
            : null;

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
                $table->index('company_id');
            });

            if ($defaultId !== null) {
                DB::table($name)->update(['company_id' => $defaultId]);
            }

            DB::statement("ALTER TABLE {$name} ALTER COLUMN company_id SET NOT NULL");
        }

        // Two companies may buy from the same vendor and use the same SKU.
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique(['tax_number']);
            $table->unique(['company_id', 'tax_number']);
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->unique(['company_id', 'sku']);
        });

        Schema::table('goods_received', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->unique(['company_id', 'idempotency_key']);
        });

        DB::statement('ALTER TABLE users ALTER COLUMN role DROP DEFAULT');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'admin'");

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'tax_number']);
            $table->unique('tax_number');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'sku']);
            $table->unique('sku');
        });

        Schema::table('goods_received', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'idempotency_key']);
            $table->unique('idempotency_key');
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('company_id'));
        }

        Schema::dropIfExists('companies');
    }
};
