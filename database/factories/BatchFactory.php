<?php

namespace Database\Factories;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'        => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'notes'       => null,
            'vendor_id'   => null,
            'status'      => BatchStatus::Open,
            'created_by'  => User::factory(),
            'archived_at' => null,
        ];
    }

    public function archived(): static
    {
        return $this->state([
            'status'      => BatchStatus::Archived,
            'archived_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(['status' => BatchStatus::Closed]);
    }

    public function underReview(): static
    {
        return $this->state(['status' => BatchStatus::UnderReview]);
    }
}
