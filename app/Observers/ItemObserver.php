<?php

namespace App\Observers;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Item;

/**
 * Keeps items.embedding in sync with items.name.
 *
 * The embedding is generated off-request in a queued job (see the note on
 * Item::$fillable — embedding is never mass-assigned or seeded).
 */
class ItemObserver
{
    public function created(Item $item): void
    {
        $this->queueEmbedding($item);
    }

    public function updated(Item $item): void
    {
        if ($item->wasChanged('name')) {
            $this->queueEmbedding($item);
        }
    }

    private function queueEmbedding(Item $item): void
    {
        // Side-effecting AI call — skipped in the test suite. Feature tests that
        // exercise matching seed items.embedding directly.
        if (app()->runningUnitTests()) {
            return;
        }

        GenerateItemEmbeddingJob::dispatch($item->id);
    }
}
