<?php

namespace Database\Seeders\Demo;

use App\Jobs\GenerateItemEmbeddingJob;
use App\Models\Item;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;

class DemoItemSeeder extends Seeder
{
    use LocalOnly;

    /**
     * uom_conversions keys are the unit string as it would appear on an invoice
     * line (lowercased), value = how many base_uom units that unit equals.
     * See Item::toBaseUnits(). Item 5 (rice) has no conversion — it is only
     * ever billed in its base unit.
     */
    private const ITEMS = [
        ['name' => 'زيت زيتون 1 لتر', 'base_uom' => 'bottle', 'uom_conversions' => ['carton' => 12]],
        ['name' => 'ملح بحري 500 غرام', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]],
        ['name' => 'سكر أبيض 1 كغم', 'base_uom' => 'kg', 'uom_conversions' => ['sack' => 50]],
        ['name' => 'طحين أبيض 1 كغم', 'base_uom' => 'kg', 'uom_conversions' => ['sack' => 25]],
        ['name' => 'أرز بسمتي 5 كغم', 'base_uom' => 'bag', 'uom_conversions' => null],
        ['name' => 'حليب كامل الدسم 1 لتر', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 12]],
        ['name' => 'معجون بندورة 400 غرام', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]],
    ];

    public function run(): void
    {
        $this->guardLocalOnly();

        foreach (self::ITEMS as $data) {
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
