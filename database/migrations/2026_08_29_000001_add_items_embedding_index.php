<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ANN index for ItemMatchingService Step 3 (semantic nearest-neighbour on
     * items.embedding). Cosine ops to match the "1 - (embedding <=> ?)" query.
     *
     * HNSW builds fine on an empty/small table (unlike ivfflat, which needs
     * training rows). pgvector >= 0.5.0 is required — it ships with the project's
     * Docker Postgres image alongside pg_trgm.
     */
    public function up(): void
    {
        $hasVector = (bool) DB::table('pg_extension')->where('extname', 'vector')->exists();

        if ($hasVector) {
            DB::statement('CREATE INDEX IF NOT EXISTS items_embedding_hnsw_idx ON items USING hnsw (embedding vector_cosine_ops)');
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS items_embedding_hnsw_idx');
    }
};
