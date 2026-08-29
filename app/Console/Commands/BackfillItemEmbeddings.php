<?php

namespace App\Console\Commands;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Item;
use App\Services\ItemEmbeddingService;
use Illuminate\Console\Command;

/**
 * Backfill / refresh items.embedding for semantic item matching.
 *
 *   php artisan items:backfill-embeddings            # only items missing an embedding, queued
 *   php artisan items:backfill-embeddings --all      # every item
 *   php artisan items:backfill-embeddings --sync     # generate inline instead of queueing
 */
class BackfillItemEmbeddings extends Command
{
    protected $signature = 'items:backfill-embeddings
        {--all : Regenerate for every item, not just those missing an embedding}
        {--sync : Generate inline now instead of dispatching queued jobs}';

    protected $description = 'Generate pgvector embeddings for catalog items used by item matching';

    public function handle(ItemEmbeddingService $embeddings): int
    {
        $query = Item::query()->when(! $this->option('all'), fn ($q) => $q->whereNull('embedding'));

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Nothing to do — all items already have embeddings.');

            return self::SUCCESS;
        }

        $this->info(($this->option('sync') ? 'Generating' : 'Queueing') . " embeddings for {$total} item(s)…");
        $bar = $this->output->createProgressBar($total);

        $query->orderBy('id')->chunkById(100, function ($items) use ($embeddings, $bar) {
            foreach ($items as $item) {
                if ($this->option('sync')) {
                    $embeddings->updateItem($item);
                } else {
                    GenerateItemEmbeddingJob::dispatch($item);
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info($this->option('sync') ? 'Done.' : 'Dispatched. Run a worker on the "embeddings" queue.');

        return self::SUCCESS;
    }
}
