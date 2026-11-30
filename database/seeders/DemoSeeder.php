<?php

namespace Database\Seeders;

use App\Models\Contract;
use App\Models\ContractLine;
use App\Models\ContractLineTier;
use App\Models\Item;
use App\Models\User;
use App\Models\Vendor;
use Database\Seeders\Demo\DemoContractSeeder;
use Database\Seeders\Demo\DemoItemSeeder;
use Database\Seeders\Demo\DemoUserSeeder;
use Database\Seeders\Demo\DemoVendorSeeder;
use Illuminate\Database\Seeder;

/**
 * Demo/test fixtures: users, vendors, items (+ UOM conversions), contracts.
 *
 * Deliberately does NOT seed invoices, invoice lines, goods received or stock
 * movements — those are append-only / event-sourced and seeding them would
 * misrepresent how the real pipeline produces them.
 *
 * Run with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('DemoSeeder refuses to run outside local/testing.');

            return;
        }

        $this->call([
            DemoUserSeeder::class,
            DemoVendorSeeder::class,
            DemoItemSeeder::class,
            DemoContractSeeder::class,
        ]);

        $this->printSummary();
    }

    private function printSummary(): void
    {
        $this->command?->table(
            ['Entity', 'Count'],
            [
                ['Users', User::count()],
                ['Vendors', Vendor::count()],
                ['Items', Item::count()],
                ['Contracts', Contract::count()],
                ['Contract lines', ContractLine::count()],
                ['Contract line tiers', ContractLineTier::count()],
                ['Items embedded', Item::whereNotNull('embedding')->count()],
            ],
        );
    }
}
