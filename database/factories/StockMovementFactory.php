<?php

namespace Database\Factories;

use App\Models\GoodsReceived;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StockMovement>
 */
class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id'     => Item::factory(),
            // Positive = inbound receipt.
            'qty_delta'   => fake()->randomFloat(2, 1, 1000),
            'uom'         => fake()->randomElement(['piece', 'kg', 'carton', 'litre', 'g']),
            'source_type' => GoodsReceived::class,
            // source_id should reference a real GoodsReceived record in production;
            // in tests, use GoodsReceived::factory()->create()->id after creating the record.
            'source_id'   => fake()->numberBetween(1, 9999),
            'unit_cost'   => fake()->numberBetween(100, 50_000), // minor units — CLAUDE.md convention
            'occurred_at' => fake()->dateTimeBetween('-3 months', 'now'),
            'created_by'  => User::factory(),
            'created_at'  => now(),
        ];
    }

    /** Outbound movement (return, correction, write-off). */
    public function outbound(): static
    {
        return $this->state(fn () => [
            'qty_delta' => -(fake()->randomFloat(2, 1, 100)),
        ]);
    }
}
