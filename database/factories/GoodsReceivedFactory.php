<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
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
            'invoice_id'      => Invoice::factory(),
            'invoice_line_id' => InvoiceLine::factory(),
            'item_id'         => Item::factory(),
            'quantity'        => fake()->randomFloat(2, 1, 500),
            'uom'             => fake()->randomElement(['piece', 'kg', 'carton', 'litre', 'g']),
            'received_at'     => fake()->dateTimeBetween('-3 months', 'now'),
            // MVP always requires a human actor — nullable for future automation.
            'received_by'     => User::factory(),
            'created_at'      => now(),
        ];
    }
}
