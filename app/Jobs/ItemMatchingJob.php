<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Models\Invoice;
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
 *   2. Transition the invoice extracted -> matching.
 *   3. For every pending line run ItemMatchingService's 3-step cascade
 *      (exact alias -> trigram fuzzy -> semantic embedding) and persist the outcome.
 *   4. All lines matched   -> transition matched, dispatch PriceValidationJob.
 *      Any line needs a human -> transition needs_review.
 *
 * Per CLAUDE.md rule 7 every transition writes an invoice_events row (via
 * Invoice::transitionTo). Contract/price validation is Session 9 (PriceValidationJob).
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

    public function handle(ItemMatchingService $matcher): void
    {
        $invoice = $this->invoice->fresh();

        // Guard: only run coming out of extraction (or resuming a retried run).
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

        // 2. extracted -> matching
        if ($invoice->status === InvoiceStatus::Extracted) {
            $invoice->transitionTo(InvoiceStatus::Matching);
        }

        // 3. Match every line still awaiting resolution.
        $invoice->load('lines');

        $pending = $invoice->lines->filter(
            fn ($line) => $line->status === LineStatus::Pending,
        );

        foreach ($pending as $line) {
            $line->setRelation('invoice', $invoice); // avoid re-querying the parent
            $matcher->applyToLine($line);
        }

        // 4. Derive the hand-off from the resulting line statuses (fresh read).
        //    pluck() applies the model cast, so normalise to LineStatus either way.
        $statuses = $invoice->lines()->pluck('status')
            ->map(fn ($s) => $s instanceof LineStatus ? $s : LineStatus::from($s));

        $allMatched = $statuses->isNotEmpty()
            && $statuses->every(fn (LineStatus $s) => $s === LineStatus::Matched);

        if ($allMatched) {
            $invoice->transitionTo(InvoiceStatus::Matched);
            PriceValidationJob::dispatch($invoice)->onQueue('invoices');

            Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$invoice->id} fully matched -> PriceValidationJob dispatched", [
                'invoice_id'  => $invoice->id,
                'lines_count' => $statuses->count(),
            ]);

            return;
        }

        $invoice->transitionTo(InvoiceStatus::NeedsReview);

        Log::channel('invoices')->info("ItemMatchingJob: Invoice #{$invoice->id} -> needs_review", [
            'invoice_id' => $invoice->id,
            'breakdown'  => $statuses->countBy(fn (LineStatus $s) => $s->value)->toArray(),
        ]);
    }

    /**
     * All retries exhausted — surface the invoice for a human instead of leaving
     * it stuck in 'matching'.
     */
    public function failed(?Throwable $exception): void
    {
        Log::channel('invoices')->error("ItemMatchingJob: failed for Invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        if ($invoice?->status === InvoiceStatus::Matching) {
            try {
                $invoice->transitionTo(
                    InvoiceStatus::NeedsReview,
                    metadata: ['error' => $exception?->getMessage(), 'stage' => 'item_matching'],
                );
            } catch (Throwable $e) {
                Log::channel('invoices')->error('ItemMatchingJob: could not transition to needs_review', [
                    'invoice_id' => $invoice->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }
    }
}
