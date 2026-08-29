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
            'vendor_id'         => fake()->boolean(80) ? Vendor::factory() : null,
            'invoice_number'    => strtoupper(fake()->bothify('INV-####-??')),
            'invoice_date'      => fake()->dateTimeBetween('-6 months', 'now'),
            'currency'          => fake()->randomElement(['ILS', 'USD', 'JOD', 'SAR', 'AED', 'EGP']),
            // Minor units: e.g. 50000 = 500.00 ILS — CLAUDE.md convention.
            'total_amount'      => fake()->numberBetween(10_000, 1_000_000),
            'total_variance'    => 0,
            'file_path'         => 'invoices/' . fake()->uuid() . '.pdf',
            'file_hash'         => hash('sha256', fake()->uuid()),
            'original_filename' => fake()->bothify('invoice-####.pdf'),
            'duplicate_of'      => null,
            // Default to uploaded status for the upload-first pipeline.
            'status'            => InvoiceStatus::Uploaded,
            'raw_ai_response'   => null,
        ];
    }

    public function uploaded(): static
    {
        return $this->state(['status' => InvoiceStatus::Uploaded]);
    }

    public function queued(): static
    {
        return $this->state(['status' => InvoiceStatus::Queued]);
    }

    public function extracting(): static
    {
        return $this->state(['status' => InvoiceStatus::Extracting]);
    }

    public function extracted(): static
    {
        return $this->state(['status' => InvoiceStatus::Extracted]);
    }

    public function extractionFailed(): static
    {
        return $this->state(['status' => InvoiceStatus::ExtractionFailed]);
    }

    public function matched(): static
    {
        return $this->state(['status' => InvoiceStatus::Matched, 'total_variance' => 0]);
    }

    public function needsReview(): static
    {
        return $this->state(fn () => [
            'status'         => InvoiceStatus::NeedsReview,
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
    public function duplicateSuspect(): static
    {
        return $this->state(fn () => [
            'status'       => InvoiceStatus::DuplicateSuspect,
            'duplicate_of' => Invoice::factory()->create()->id,
        ]);
    }
}
