<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || User::where('email', 'admin@admin.com')->exists()) {
            return;
        }

        $company = Company::firstOrCreate(['name' => 'Default company']);

        (new User)->forceFill([
            'company_id' => $company->id,
            'name'       => 'Admin',
            'email'      => 'admin@admin.com',
            'role'       => UserRole::Admin,
            'password'   => Hash::make('password'),
        ])->save();
    }
}
