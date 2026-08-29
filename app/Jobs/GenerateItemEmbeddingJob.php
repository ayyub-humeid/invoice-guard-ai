<?php

namespace App\Jobs;

use App\Models\Item;
use App\Services\EmbeddingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * GenerateItemEmbeddingJob
 *
 * Vectorises an item's name into items.embedding (pgvector vector(1536)) so
 * ItemMatchingService Step 3 (semantic search) can find it.
 *
 * Triggered by ItemObserver on create / name change, and by the
 * `items:backfill-embeddings` command for rows still missing an embedding.
 *
 * Failures are swallowed (logged, not rethrown): a transient embedding-provider
 * outage must never block item management. The backfill command re-processes any
 * row left with a null embedding.
 */
class GenerateItemEmbeddingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly int $itemId,
    ) {
        $this->onQueue('invoices');
    }

    public function handle(EmbeddingService $embeddings): void
    {
        $item = Item::find($this->itemId);

        if ($item === null) {
            return;
        }

        try {
            $vector  = $embeddings->embed($item->name);
            $literal = $embeddings->toVectorLiteral($vector);

            // Raw UPDATE — pgvector has no Eloquent cast, and this must not fire
            // model events (would re-trigger ItemObserver).
            DB::update('UPDATE items SET embedding = ?::vector, updated_at = now() WHERE id = ?', [
                $literal,
                $item->id,
            ]);

            Log::channel('invoices')->info("GenerateItemEmbeddingJob: embedded item #{$item->id}", [
                'item_id'    => $item->id,
                'dimensions' => count($vector),
            ]);
        } catch (Throwable $e) {
            Log::channel('invoices')->warning("GenerateItemEmbeddingJob: failed to embed item #{$item->id}", [
                'item_id' => $item->id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
