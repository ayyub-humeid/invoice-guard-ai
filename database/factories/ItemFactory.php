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
        ['base' => 'piece',  'conversions' => ['carton' => 24, 'box' => 12]],
        ['base' => 'kg',     'conversions' => ['bag' => 50]],
        ['base' => 'liter',  'conversions' => ['bottle' => 12]],
        ['base' => 'gram',   'conversions' => ['kg' => 1000]],
        ['base' => 'unit',   'conversions' => ['box' => 10]],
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
