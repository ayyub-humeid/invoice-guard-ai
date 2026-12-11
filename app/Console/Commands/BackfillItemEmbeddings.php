<?php

namespace App\Console\Commands;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Company;
use App\Models\Item;
use App\Tenancy\CompanyContext;
use Illuminate\Console\Command;

/**
 * Generates items.embedding vectors for the semantic item-matching search.
 *
 * Run after seeding the catalog, or as a cron safety net for rows whose
 * GenerateItemEmbeddingJob failed (the job swallows transient provider errors).
 */
class BackfillItemEmbeddings extends Command
{
    protected $signature = 'items:backfill-embeddings
                            {--sync : Generate inline instead of queueing}
                            {--all : Re-embed every item, not just those missing an embedding}';

    protected $description = 'Generate items.embedding vectors for semantic item matching';

    public function handle(): int
    {
        Company::query()->orderBy('id')->each(function (Company $company): void {
            $this->info("Company #{$company->id} {$company->name}");

            CompanyContext::runFor($company->id, fn () => $this->backfill());
        });

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function backfill(): void
    {
        $query = Item::query()
            ->when(! $this->option('all'), fn ($q) => $q->whereNull('embedding'));

        $count = $query->count();

        if ($count === 0) {
            $this->info('All items already have embeddings.');

            return;
        }

        $verb = $this->option('sync') ? 'Generating' : 'Queueing';
        $this->info("{$verb} embeddings for {$count} item(s)...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $query->select('id')->chunkById(200, function ($items) use ($bar): void {
            foreach ($items as $item) {
                $this->option('sync')
                    ? GenerateItemEmbeddingJob::dispatchSync($item->id)
                    : GenerateItemEmbeddingJob::dispatch($item->id);

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
    }
}
