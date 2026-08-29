<?php

namespace App\Jobs;

use App\Models\Item;
use App\Services\ItemEmbeddingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * GenerateItemEmbeddingJob
 *
 * Populates items.embedding so ItemMatchingService can do semantic (pgvector)
 * matching. Dispatched by ItemObserver on create / name change, and in bulk by
 * `php artisan items:backfill-embeddings`.
 *
 * Kept off the `invoices` queue so a slow/unavailable embeddings API never
 * stalls invoice extraction or matching.
 */
class GenerateItemEmbeddingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 30;

    public int $backoff = 10;

    public function __construct(
        public readonly Item $item,
    ) {
        $this->onQueue('embeddings');
    }

    public function handle(ItemEmbeddingService $embeddings): void
    {
        $embeddings->updateItem($this->item);

        Log::info("GenerateItemEmbeddingJob: embedding updated for item #{$this->item->id}");
    }

    public function failed(?\Throwable $e): void
    {
        Log::warning("GenerateItemEmbeddingJob: failed for item #{$this->item->id}", [
            'error' => $e?->getMessage(),
        ]);
    }
}
