<?php

namespace Database\Seeders\Demo;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\Demo\Concerns\LocalOnly;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    use LocalOnly;

    /**
     * "Manager" from the original spec is intentionally omitted: App\Enums\UserRole
     * has no matching case (only admin, finance, procurement, warehouse exist).
     */
    private const USERS = [
        ['name' => 'Sara', 'email' => 'sara@demo.test', 'role' => UserRole::Finance],
        ['name' => 'Lina', 'email' => 'lina@demo.test', 'role' => UserRole::Procurement],
        ['name' => 'Omar', 'email' => 'omar@demo.test', 'role' => UserRole::Warehouse],
        ['name' => 'Admin', 'email' => 'admin@demo.test', 'role' => UserRole::Admin],
    ];

    public function run(): void
    {
        $this->guardLocalOnly();

        foreach (self::USERS as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name'              => $user['name'],
                    'role'              => $user['role'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
        }

        $this->command?->warn('DemoUserSeeder: skipped "Manager" — no matching UserRole case exists.');
    }
}
