<?php

namespace Database\Seeders\Demo;

use App\Models\Contract;
use App\Models\ContractLine;
use App\Models\ContractLineTier;
use App\Models\Item;
use App\Models\Vendor;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoContractSeeder extends Seeder
{
    use LocalOnly;

    public function run(array $contracts): void
    {
        $this->guardLocalOnly();

        foreach ($contracts as $data) {
            $this->seedContract($data);
        }
    }

    private function seedContract(array $data): void
    {
        $vendor = Vendor::where('tax_number', $data['vendor_tax_number'])->first();

        if (! $vendor) {
            throw new RuntimeException("DemoContractSeeder: no vendor with tax_number {$data['vendor_tax_number']}. Run DemoVendorSeeder first.");
        }

        DB::transaction(function () use ($vendor, $data) {
            $contract = Contract::updateOrCreate(
                ['vendor_id' => $vendor->id, 'contract_number' => $data['contract_number']],
                [
                    'valid_from' => $data['valid_from'],
                    'valid_to'   => $data['valid_to'],
                    'currency'   => 'ILS',
                ],
            );

            foreach ($data['lines'] as $lineData) {
                $item = Item::where('name', $lineData['item'])->first();

                if (! $item) {
                    throw new RuntimeException("DemoContractSeeder: no item named \"{$lineData['item']}\". Run DemoItemSeeder first.");
                }

                $line = ContractLine::updateOrCreate(
                    ['contract_id' => $contract->id, 'item_id' => $item->id],
                    [],
                );

                foreach ($lineData['tiers'] as $tier) {
                    ContractLineTier::updateOrCreate(
                        ['contract_line_id' => $line->id, 'min_qty' => $tier['min_qty']],
                        ['agreed_price' => $tier['agreed_price']],
                    );
                }
            }
        });
    }
}
