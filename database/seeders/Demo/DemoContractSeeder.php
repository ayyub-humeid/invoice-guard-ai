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

    /**
     * Prices are minor units (agorot): 2000 = ₪20.00.
     * Currency is set to ILS explicitly — `contracts.currency` defaults to
     * 'SAR' in the migration, which does not fit this vendor/price context.
     *
     * HD-2026-H1 is deliberately expired (valid_to 2026-08-31) and AN-2026-H1
     * is deliberately the superseded contract — both intentional fixtures,
     * not bugs, per the spec.
     */
    private const CONTRACTS = [
        [
            'vendor_tax_number' => '512345678',
            'contract_number'   => 'AN-2026-H1',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-06-30',
            'lines'             => [
                [
                    'item'  => 'زيت زيتون 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2000],
                        ['min_qty' => 100, 'agreed_price' => 1850],
                        ['min_qty' => 500, 'agreed_price' => 1700],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '512345678',
            'contract_number'   => 'AN-2026-H2',
            'valid_from'        => '2026-07-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                [
                    'item'  => 'زيت زيتون 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2100],
                        ['min_qty' => 100, 'agreed_price' => 1950],
                        ['min_qty' => 500, 'agreed_price' => 1800],
                    ],
                ],
                [
                    'item'  => 'ملح بحري 500 غرام',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 300],
                        ['min_qty' => 200, 'agreed_price' => 280],
                    ],
                ],
                [
                    'item'  => 'سكر أبيض 1 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 400],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '523456789',
            'contract_number'   => 'GW-2026',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-12-31',
            'lines'             => [
                [
                    'item'  => 'طحين أبيض 1 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 350],
                        ['min_qty' => 1000, 'agreed_price' => 330],
                    ],
                ],
                [
                    'item'  => 'أرز بسمتي 5 كغم',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 2200],
                    ],
                ],
            ],
        ],
        [
            'vendor_tax_number' => '534567890',
            'contract_number'   => 'HD-2026-H1',
            'valid_from'        => '2026-01-01',
            'valid_to'          => '2026-08-31',
            'lines'             => [
                [
                    'item'  => 'حليب كامل الدسم 1 لتر',
                    'tiers' => [
                        ['min_qty' => 1, 'agreed_price' => 450],
                        ['min_qty' => 240, 'agreed_price' => 420],
                    ],
                ],
            ],
        ],
    ];

    public function run(): void
    {
        $this->guardLocalOnly();

        foreach (self::CONTRACTS as $data) {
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
