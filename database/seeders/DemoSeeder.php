<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Item;
use App\Models\User;
use App\Models\Vendor;
use App\Tenancy\CompanyContext;
use Database\Seeders\Demo\DemoCompanies;
use Database\Seeders\Demo\DemoContractSeeder;
use Database\Seeders\Demo\DemoItemSeeder;
use Database\Seeders\Demo\DemoUserSeeder;
use Database\Seeders\Demo\DemoVendorSeeder;
use Illuminate\Database\Seeder;

/**
 * Demo/test fixtures for three isolated companies: users, vendors, items
 * (+ UOM conversions) and contracts.
 *
 * Deliberately does NOT seed invoices, invoice lines, goods received or stock
 * movements — those are append-only / event-sourced and seeding them would
 * misrepresent how the real pipeline produces them.
 *
 * Run with: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    private const SUPER_ADMIN = 'super@demo.test';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('DemoSeeder refuses to run outside local/testing.');

            return;
        }

        foreach (DemoCompanies::all() as $data) {
            $company = $this->company($data);

            CompanyContext::runFor($company->id, function () use ($data): void {
                $this->callWith(DemoUserSeeder::class, ['users' => $data['users']]);
                $this->callWith(DemoVendorSeeder::class, ['vendors' => $data['vendors']]);
                $this->callWith(DemoItemSeeder::class, ['items' => $data['items']]);
                $this->callWith(DemoContractSeeder::class, ['contracts' => $data['contracts']]);
            });
        }

        User::firstOrCreate(
            ['email' => self::SUPER_ADMIN],
            ['name' => 'Super Admin', 'role' => UserRole::SuperAdmin, 'password' => 'password'],
        );

        $this->printSummary();
    }

    /** The company its first admin already belongs to, so existing data stays with it. */
    private function company(array $data): Company
    {
        $admin = collect($data['users'])->firstWhere('role', UserRole::Admin);

        $company = User::where('email', $admin['email'])->first()?->company ?? new Company;
        $company->fill(['name' => $data['name']])->save();

        return $company;
    }

    private function printSummary(): void
    {
        $this->command?->info('Super admin sign-in: '.self::SUPER_ADMIN);
        $this->command?->table(
            ['Company', 'Admin sign-in', 'Users', 'Vendors', 'Items', 'Contracts'],
            Company::orderBy('id')->get()->map(fn (Company $company) => CompanyContext::runFor($company->id, fn () => [
                $company->name,
                $company->users()->where('role', UserRole::Admin->value)->value('email'),
                $company->users()->count(),
                Vendor::count(),
                Item::count(),
                Contract::count(),
            ]))->all(),
        );
    }
}
