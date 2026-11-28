<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GoodsReceived>
 */
class GoodsReceivedFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id'  => Invoice::factory(),
            'received_at' => fake()->dateTimeBetween('-3 months', 'now'),
            // Every receipt has a human actor (NOT NULL, restrict on delete).
            'received_by' => User::factory(),
            'created_at'  => now(),
        ];
    }
}
