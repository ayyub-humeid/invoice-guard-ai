<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // pg_trgm is always required (fuzzy name matching).
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        // pgvector is required in production. In dev environments where it
        // hasn't been installed yet the extension is skipped and the embedding
        // column falls back to a bytea — the semantic matching step (Step 3)
        // already handles its absence via a try/catch in ItemMatchingService.
        $hasVector = (bool) DB::table('pg_available_extensions')
            ->where('name', 'vector')
            ->exists();

        if ($hasVector) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        }

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->string('base_uom', 20);
            $table->json('uom_conversions')->nullable();
            $table->timestamps();
        });

        if ($hasVector) {
            DB::statement('ALTER TABLE items ADD COLUMN embedding vector(1536)');
        } else {
            DB::statement('ALTER TABLE items ADD COLUMN embedding bytea');
        }

        DB::statement('CREATE INDEX items_name_trgm_idx ON items USING GIN (name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
