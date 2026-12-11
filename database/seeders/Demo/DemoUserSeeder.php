<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Tenancy\CompanyContext;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    use LocalOnly;

    public function run(array $users): void
    {
        $this->guardLocalOnly();

        foreach ($users as $user) {
            // forceFill: company_id is deliberately not mass assignable.
            User::firstOrNew(['email' => $user['email']])->forceFill([
                'company_id'        => CompanyContext::requireId(),
                'name'              => $user['name'],
                'role'              => $user['role'],
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
