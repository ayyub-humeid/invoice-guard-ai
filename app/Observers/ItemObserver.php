<?php

namespace App\Observers;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Item;

/**
 * Keeps items.embedding in sync with the catalog text used for semantic
 * matching. Only the name/SKU affect the embedding, so we skip regeneration
 * for unrelated updates (base_uom, uom_conversions, ...).
 *
 * Disabled entirely when config('matching.auto_embed') is false (the test
 * suite) so unrelated tests never hit the embeddings API.
 */
class ItemObserver
{
    public function created(Item $item): void
    {
        if (config('matching.auto_embed')) {
            GenerateItemEmbeddingJob::dispatch($item);
        }
    }

    public function updated(Item $item): void
    {
        if (! config('matching.auto_embed')) {
            return;
        }

        if ($item->wasChanged('name') || $item->wasChanged('sku')) {
            GenerateItemEmbeddingJob::dispatch($item);
        }
    }
}
