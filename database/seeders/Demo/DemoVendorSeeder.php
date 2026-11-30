<?php

namespace Database\Seeders\Demo;

use App\Models\Vendor;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;

class DemoVendorSeeder extends Seeder
{
    use LocalOnly;

    /**
     * `vendors` has a single `name` column (no name_ar/name_en split), so the
     * Arabic name is stored as the canonical name — the app is Arabic-RTL by default.
     */
    private const VENDORS = [
        ['name' => 'النجاح للأغذية', 'tax_number' => '512345678'],
        ['name' => 'القمح الذهبي للمطاحن', 'tax_number' => '523456789'],
        ['name' => 'ألبان الخليل', 'tax_number' => '534567890'],
    ];

    public function run(): void
    {
        $this->guardLocalOnly();

        foreach (self::VENDORS as $vendor) {
            Vendor::updateOrCreate(
                ['tax_number' => $vendor['tax_number']],
                ['name' => $vendor['name']],
            );
        }
    }
}
