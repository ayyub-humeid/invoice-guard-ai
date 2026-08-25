<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\VendorItemAlias>
 */
class VendorItemAliasFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vendor_id'  => Vendor::factory(),
            'raw_text'   => ucwords(fake()->words(fake()->numberBetween(2, 6), true)),
            'item_id'    => Item::factory(),
            'confidence' => fake()->randomFloat(4, 0.5, 1.0),
        ];
    }

    /** Manually confirmed alias — confidence = 1. */
    public function confirmed(): static
    {
        return $this->state(['confidence' => '1.0000']);
    }

    /** Low-confidence alias awaiting human review. */
    public function unreviewed(): static
    {
        return $this->state(['confidence' => fake()->randomFloat(4, 0.5, 0.75)]);
    }
}
