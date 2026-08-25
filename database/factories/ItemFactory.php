<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Item>
 */
class ItemFactory extends Factory
{
    /** Realistic UOM sets matching the uom_conversions schema comment. */
    private static array $uomSets = [
        ['base' => 'piece',  'conversions' => ['carton' => 24, 'box' => 12, 'dozen' => 12]],
        ['base' => 'kg',     'conversions' => ['bag' => 50, 'sack' => 25]],
        ['base' => 'litre',  'conversions' => ['drum' => 200, 'can' => 5, 'gallon' => 3.785]],
        ['base' => 'g',      'conversions' => ['kg' => 1000, 'bag' => 500]],
        ['base' => 'metre',  'conversions' => ['roll' => 100]],
    ];

    public function definition(): array
    {
        $uomSet = fake()->randomElement(self::$uomSets);

        return [
            'name'            => ucwords(fake()->words(fake()->numberBetween(2, 4), true)),
            'sku'             => strtoupper(fake()->bothify('??-####-??')),
            'base_uom'        => $uomSet['base'],
            'uom_conversions' => $uomSet['conversions'],
            // embedding intentionally null — written only by the AI queue job, never seeded.
            'embedding'       => null,
        ];
    }
}
