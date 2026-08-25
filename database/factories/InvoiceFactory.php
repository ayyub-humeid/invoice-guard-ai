<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vendor_id'       => fake()->boolean(80) ? Vendor::factory() : null,
            'invoice_number'  => strtoupper(fake()->bothify('INV-####-??')),
            'invoice_date'    => fake()->dateTimeBetween('-6 months', 'now'),
            'currency'        => fake()->randomElement(['SAR', 'USD', 'EUR', 'AED']),
            // Minor units: e.g. 50000 = 500.00 SAR — CLAUDE.md convention.
            'total_amount'    => fake()->numberBetween(10_000, 1_000_000),
            'total_variance'  => 0,
            'file_path'       => 'invoices/' . fake()->uuid() . '.pdf',
            'file_hash'       => hash('sha256', fake()->uuid()),
            'duplicate_of'    => null,
            // Start as pending — use syncStatusFromLines() to derive final status.
            'status'          => InvoiceStatus::Pending,
            'raw_ai_response' => null,
        ];
    }

    public function processing(): static
    {
        return $this->state(['status' => InvoiceStatus::Processing]);
    }

    public function matched(): static
    {
        return $this->state(['status' => InvoiceStatus::Matched, 'total_variance' => 0]);
    }

    public function mismatched(): static
    {
        return $this->state(fn () => [
            'status'         => InvoiceStatus::Mismatched,
            'total_variance' => -fake()->numberBetween(100, 50_000), // negative = overcharge
        ]);
    }

    public function approved(): static
    {
        return $this->state(['status' => InvoiceStatus::Approved]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => InvoiceStatus::Rejected]);
    }

    /** Creates a duplicate that references an existing canonical invoice. */
    public function duplicate(): static
    {
        return $this->state(fn () => [
            'status'       => InvoiceStatus::Duplicate,
            'duplicate_of' => Invoice::factory()->create()->id,
        ]);
    }
}
