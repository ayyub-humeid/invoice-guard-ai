<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Services\ItemMatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ItemMatchingJob — Session 8 (CLOSED-loop item matching)
 *
 * Pipeline position:  extracted -> [matching] -> (matched | needs_review)
 *
 *   1. Resolve the invoice vendor from the AI payload (per-vendor aliases need it).
 *   2. Transition the invoice extracted -> matching (last manual transition).
 *   3. Match every pending line via the 3-step cascade. Each line writes through
 *      InvoiceLine::transitionTo(), so InvoiceLineObserver derives the invoice
 *      status (CLAUDE.md rule 3). This job never writes invoices.status.
 *   4. Dispatch PriceValidationJob if any line matched to a catalog item.
 */
class ItemMatchingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    public function handle(ItemMatchingService $matcher, InvoiceService $invoices): void
    {
        $invoice = $this->invoice->fresh();

        if ($invoice === null) {
            Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$this->invoice->id} was deleted before the job ran, skipping.");

            return;
        }

        if (! in_array($invoice->status, [InvoiceStatus::Extracted, InvoiceStatus::Matching], true)) {
            Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$invoice->id} at {$invoice->status->value}, skipping.", [
                'invoice_id' => $invoice->id,
                'status'     => $invoice->status->value,
            ]);

            return;
        }

        // 1. Vendor resolution — needed for Step 1 (per-vendor alias) lookups.
        $matcher->resolveVendor($invoice);
        $invoice->refresh();

        // A rescan of an invoice we already have stops here for a human to decide.
        if ($invoices->flagDuplicateByNumber($invoice)) {
            Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$invoice->id} is a duplicate of #{$invoice->duplicate_of}, matching skipped.");

            return;
        }

        // 2. extracted -> matching (the last manual transition on this invoice).
        if ($invoice->status === InvoiceStatus::Extracted) {
            $invoice->transitionTo(InvoiceStatus::Matching);
        }

        // 3. Match every line still awaiting resolution. The observer will
        //    derive the invoice status from the resulting line statuses.
        $invoice->load('lines');

        foreach ($invoice->lines as $line) {
            if ($line->status !== LineStatus::Pending) {
                continue;
            }

            $line->setRelation('invoice', $invoice);
            $matcher->applyToLine($line);
        }

        // 4. Hand off to price validation if any line reached matched.
        $this->dispatchPriceValidation($invoice->fresh());
    }

    /**
     * All retries exhausted — hand still-pending lines to a human so the invoice
     * doesn't stay stuck in 'matching'.
     */
    public function failed(?Throwable $exception): void
    {
        Log::channel('invoices')->error("ItemMatchingJob: failed for Invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        if ($invoice === null) {
            return;
        }

        foreach ($invoice->lines()->where('status', LineStatus::Pending->value)->get() as $line) {
            $line->setRelation('invoice', $invoice);
            $line->transitionTo(
                LineStatus::ReviewNeeded,
                metadata: ['stage' => 'item_matching', 'error' => $exception?->getMessage()],
                attributes: ['mismatch_reason' => 'item_matching_failed'],
            );
        }

        $this->dispatchPriceValidation($invoice->fresh());
    }

    private function dispatchPriceValidation(Invoice $invoice): void
    {
        if ($invoice->lines()->where('status', LineStatus::Matched->value)->exists()) {
            PriceValidationJob::dispatch($invoice)->onQueue('invoices');
        }
    }
}
