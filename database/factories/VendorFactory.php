<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vendor>
 */
class VendorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'          => fake()->company(),
            'tax_number'    => fake()->boolean(80)
                ? fake()->numerify('3##########3')  // Saudi VAT format
                : null,
            'contact_email' => fake()->boolean(90) ? fake()->companyEmail() : null,
            'contact_phone' => fake()->boolean(80) ? fake()->phoneNumber() : null,
        ];
    }
}
