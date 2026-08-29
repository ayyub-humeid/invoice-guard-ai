<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\Embeddings;

/**
 * ItemEmbeddingService
 *
 * Generates and persists the pgvector embedding used for semantic item
 * matching (ItemMatchingService stage: vector similarity).
 *
 * The `items.embedding` column is `vector(1536)` and is intentionally NOT
 * mass-assignable (see App\Models\Item) — it is written only here, via a raw
 * UPDATE with an explicit `::vector` cast.
 *
 * Per CLAUDE.md rule 9: business logic lives in app/Services.
 */
class ItemEmbeddingService
{
    /**
     * Generate an embedding vector for arbitrary text.
     *
     * @return array<int, float>
     */
    public function embed(string $text): array
    {
        $dimensions = (int) config('matching.embedding_dimensions', 1536);

        return Embeddings::for([trim($text)])
            ->dimensions($dimensions)
            ->generate()
            ->first();
    }

    /**
     * The text we embed for an item — its catalog name, plus SKU when present.
     */
    public function textFor(Item $item): string
    {
        return trim($item->name . ($item->sku ? " ({$item->sku})" : ''));
    }

    /**
     * (Re)generate and persist the embedding for a single item.
     */
    public function updateItem(Item $item): void
    {
        $vector = $this->embed($this->textFor($item));

        DB::update(
            'UPDATE items SET embedding = ?::vector, updated_at = ? WHERE id = ?',
            [$this->toVectorLiteral($vector), now(), $item->id],
        );
    }

    /**
     * Format a PHP float array as a Postgres pgvector literal: `[0.1,0.2,...]`.
     *
     * @param  array<int, float|int>  $vector
     */
    public function toVectorLiteral(array $vector): string
    {
        return '[' . implode(',', array_map(
            static fn ($v): string => rtrim(rtrim(sprintf('%.8F', (float) $v), '0'), '.'),
            $vector,
        )) . ']';
    }
}
