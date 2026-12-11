<?php

namespace Database\Seeders\Demo;

use App\Models\Vendor;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;

class DemoVendorSeeder extends Seeder
{
    use LocalOnly;

    public function run(array $vendors): void
    {
        $this->guardLocalOnly();

        foreach ($vendors as $vendor) {
            Vendor::updateOrCreate(
                ['tax_number' => $vendor['tax_number']],
                ['name' => $vendor['name']],
            );
        }
    }
}
