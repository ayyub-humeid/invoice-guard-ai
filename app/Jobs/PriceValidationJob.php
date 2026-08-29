<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * PriceValidationJob — Session 9 stub
 *
 * Dispatched by ItemMatchingJob once every line is matched to a catalog item.
 * Session 9 will implement:
 *   1. Resolve the contract price valid on the INVOICE DATE (effective-dated):
 *      contracts -> contract_lines -> contract_line_tiers (CLAUDE.md rule 4).
 *   2. Convert billed UOM -> item.base_uom before any comparison (rule 5).
 *   3. Compare billed_price vs expected_price; write expected_price / variance_amount.
 *   4. Set line status: matched | price_mismatch | uom_mismatch (rule 3).
 *   5. Invoice::syncStatusFromLines() to derive the invoice status.
 *
 * No-op until Session 9.
 */
class PriceValidationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    public function handle(): void
    {
        Log::channel('invoices')->info(
            "PriceValidationJob: Invoice #{$this->invoice->id} queued for price validation (Session 9 stub — no-op)",
            ['invoice_id' => $this->invoice->id],
        );
    }
}
