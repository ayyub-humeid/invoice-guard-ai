<?php

namespace App\Services;

use Laravel\Ai\Embeddings;

/**
 * EmbeddingService
 *
 * Thin wrapper over the Laravel AI SDK embeddings API. Used by:
 *   - GenerateItemEmbeddingJob  → vectorises items.name into items.embedding
 *   - ItemMatchingService (Step 3) → vectorises an invoice line's raw_item_text
 *
 * Provider/model come from config('ai.default_for_embeddings') (openai →
 * text-embedding-3-small). Dimensions are pinned to 1536 to match the
 * `items.embedding vector(1536)` column.
 *
 * Per CLAUDE.md rule 6 this is only ever called from queued jobs, never the
 * HTTP request.
 */
class EmbeddingService
{
    /** Must equal the pgvector column dimension: items.embedding vector(1536). */
    public const DIMENSIONS = 1536;

    /**
     * Generate an embedding vector for a single piece of text.
     *
     * @return array<int, float>
     */
    public function embed(string $text): array
    {
        return Embeddings::for([$this->normalise($text)])
            ->dimensions(self::DIMENSIONS)
            ->generate()
            ->first();
    }

    /**
     * Format a float vector as a pgvector literal, e.g. "[0.1,0.2,0.3]".
     * Bind it with an explicit cast: "embedding <=> ?::vector".
     *
     * @param  array<int, float|int>  $vector
     */
    public function toVectorLiteral(array $vector): string
    {
        $parts = array_map(
            static fn ($v): string => rtrim(rtrim(sprintf('%.8F', (float) $v), '0'), '.') ?: '0',
            $vector,
        );

        return '[' . implode(',', $parts) . ']';
    }

    /** Collapse whitespace so equivalent text yields a stable embedding-cache key. */
    private function normalise(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
