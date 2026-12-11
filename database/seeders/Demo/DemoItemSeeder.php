<?php

namespace Database\Seeders\Demo;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Item;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;

class DemoItemSeeder extends Seeder
{
    use LocalOnly;

    public function run(array $items): void
    {
        $this->guardLocalOnly();

        foreach ($items as $data) {
            $item = Item::updateOrCreate(
                ['name' => $data['name']],
                [
                    'base_uom'        => $data['base_uom'],
                    'uom_conversions' => $data['uom_conversions'],
                ],
            );

            // Mirrors ItemObserver's own guard: never make a real embedding-provider
            // call from the test suite. dispatchSync (not dispatch) so seeding guarantees
            // every item is embedded even with no queue worker running.
            if (! app()->runningUnitTests()) {
                GenerateItemEmbeddingJob::dispatchSync($item->id);
            }
        }
    }
}
