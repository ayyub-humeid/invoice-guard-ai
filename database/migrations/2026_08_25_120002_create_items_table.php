<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // pgvector and pg_trgm are pre-installed in the Docker Postgres image.
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->string('base_uom', 20);        // e.g. "piece", "kg", "litre"
            // {"carton": 24, "box": 12} means 1 carton = 24 base units
            $table->json('uom_conversions')->nullable();
            $table->timestamps();
        });

        // Blueprint has no native vector type — add via raw ALTER.
        DB::statement('ALTER TABLE items ADD COLUMN embedding vector(1536)');

        // GIN index on name for pg_trgm fuzzy search (ILIKE '%...%' / similarity()).
        DB::statement('CREATE INDEX items_name_trgm_idx ON items USING GIN (name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
