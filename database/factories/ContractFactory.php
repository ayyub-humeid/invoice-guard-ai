<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Contract>
 */
class ContractFactory extends Factory
{
    public function definition(): array
    {
        $validFrom = fake()->dateTimeBetween('-1 year', '-1 month');
        $hasEndDate = fake()->boolean(70);

        return [
            'vendor_id'       => Vendor::factory(),
            'item_id'         => Item::factory(),
            // Minor units: e.g. 1000 = 10.00 SAR — CLAUDE.md convention.
            'agreed_price'    => fake()->numberBetween(100, 100_000),
            'valid_from'      => $validFrom,
            'valid_to'        => $hasEndDate
                ? fake()->dateTimeBetween($validFrom, '+1 year')
                : null,
            'qty_tier_min'    => fake()->randomElement([0, 10, 50, 100, 500]),
            'free_goods_rule' => fake()->boolean(20)
                ? ['buy' => fake()->numberBetween(5, 20), 'get' => 1]
                : null,
        ];
    }

    /** A contract that is currently active (valid_from in past, no expiry). */
    public function active(): static
    {
        return $this->state([
            'valid_from' => now()->subMonths(3),
            'valid_to'   => null,
        ]);
    }

    /** A contract that has expired. */
    public function expired(): static
    {
        return $this->state([
            'valid_from' => now()->subYear(),
            'valid_to'   => now()->subMonth(),
        ]);
    }
}
