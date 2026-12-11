<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use App\Tenancy\CompanyContext;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id'        => fn () => CompanyContext::id() ?? Company::factory(),
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => static::$password ??= Hash::make('password'),
            'remember_token'    => Str::random(10),
            'role'              => UserRole::Admin,
        ];
    }

    public function superAdmin(): static  { return $this->state(['role' => UserRole::SuperAdmin, 'company_id' => null]); }
    public function admin(): static       { return $this->state(['role' => UserRole::Admin]); }
    public function finance(): static     { return $this->state(['role' => UserRole::Finance]); }
    public function procurement(): static { return $this->state(['role' => UserRole::Procurement]); }
    public function warehouse(): static   { return $this->state(['role' => UserRole::Warehouse]); }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
