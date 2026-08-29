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
 * ItemMatchingJob — Session 8 Stub
 *
 * This job will implement the CLOSED-loop item matching pipeline:
 *   1. For each invoice_line with status='pending', attempt to match
 *      against the item catalog using pgvector similarity + pg_trgm fuzzy search
 *   2. Resolve contract price valid on invoice_date
 *   3. Compare billed_price vs expected_price (with UOM conversion)
 *   4. Set line status: matched | price_mismatch | uom_mismatch | not_found
 *   5. Derive invoice status from lines via Invoice::syncStatusFromLines()
 *
 * Implemented in Session 8 (Item Matching).
 */
class ItemMatchingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    /**
     * Execute the job.
     * Placeholder — full implementation in Session 8.
     */
    public function handle(): void
    {
        Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$this->invoice->id} queued for matching (Session 8 stub — no-op)", [
            'invoice_id' => $this->invoice->id,
        ]);

        // TODO Session 8: implement full item matching logic here.
    }
}
