<?php

namespace Database\Factories;

use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InvoiceLine>
 */
class InvoiceLineFactory extends Factory
{
    public function definition(): array
    {
        $quantity      = fake()->randomFloat(2, 1, 500);
        $billedPrice   = fake()->numberBetween(100, 50_000); // minor units
        $lineTotal     = (int) round($quantity * $billedPrice);
        $hasContract   = fake()->boolean(70);
        $expectedPrice = $hasContract ? fake()->numberBetween(100, 50_000) : null;
        $variance      = $expectedPrice !== null
            ? $lineTotal - (int) round($quantity * $expectedPrice)
            : null;

        return [
            'invoice_id'      => Invoice::factory(),
            'raw_item_text'   => ucwords(fake()->words(fake()->numberBetween(2, 5), true)),
            'item_id'         => fake()->boolean(85) ? Item::factory() : null,
            'quantity'        => $quantity,
            'uom'             => fake()->randomElement(['piece', 'kg', 'carton', 'box', 'litre', 'g']),
            'billed_price'    => $billedPrice,
            'line_total'      => $lineTotal,
            // Pending by default — set by the matching service after AI extraction.
            'status'          => LineStatus::Pending,
            'mismatch_reason' => null,
            'expected_price'  => $expectedPrice,
            'variance_amount' => $variance,
            'confidence'      => fake()->randomFloat(4, 0.6, 1.0),
        ];
    }

    /** Line where billed == contracted price. */
    public function matched(): static
    {
        return $this->state(fn (array $attrs) => [
            'status'          => LineStatus::Matched,
            'expected_price'  => $attrs['billed_price'],
            'variance_amount' => 0,
            'mismatch_reason' => null,
        ]);
    }

    /** Line with a price overcharge (negative variance = overcharge). */
    public function priceMismatch(): static
    {
        return $this->state(fn (array $attrs) => [
            'status'          => LineStatus::PriceMismatch,
            'expected_price'  => (int) ($attrs['billed_price'] * 0.9), // contracted 10% cheaper
            'variance_amount' => (int) ($attrs['quantity'] * $attrs['billed_price'] * 0.1),
            'mismatch_reason' => 'Billed price exceeds agreed contract price.',
        ]);
    }

    /** Line where item could not be identified in the catalogue. */
    public function notFound(): static
    {
        return $this->state([
            'status'          => LineStatus::NotFound,
            'item_id'         => null,
            'expected_price'  => null,
            'variance_amount' => null,
            'mismatch_reason' => 'No matching item found in the catalogue.',
        ]);
    }

    /** Line approved by a human reviewer despite mismatch. */
    public function approved(): static
    {
        return $this->state(['status' => LineStatus::Approved]);
    }

    /** Line flagged for dispute. */
    public function disputed(): static
    {
        return $this->state(['status' => LineStatus::Disputed]);
    }
}
