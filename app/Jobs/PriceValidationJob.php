<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Events\PriceVarianceDetected;
use App\Models\Invoice;
use App\Services\PriceValidationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * PriceValidationJob — Session 9
 *
 * Runs after ItemMatchingJob. Each line writes through
 * {@see \App\Models\InvoiceLine::transitionTo()}, so InvoiceLineObserver
 * derives the invoice status from the resulting line statuses (CLAUDE.md rule 3).
 *
 * If any variance is found, emit PriceVarianceDetected so the UI lights up the
 * variance badge. Nothing posts to the stock ledger here — approval is a
 * separate human step (CLAUDE.md rule 8).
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

    public function handle(PriceValidationService $validator): void
    {
        $invoice = $this->invoice->fresh();

        if ($invoice === null) {
            Log::channel('invoices')->info("PriceValidationJob: Invoice #{$this->invoice->id} was deleted before the job ran, skipping.");

            return;
        }

        // Observer may have already set the invoice to matched/needs_review.
        if (! in_array($invoice->status, [InvoiceStatus::Matched, InvoiceStatus::NeedsReview], true)) {
            Log::channel('invoices')->info(
                "PriceValidationJob: Invoice #{$invoice->id} at {$invoice->status->value}, skipping.",
                ['invoice_id' => $invoice->id, 'status' => $invoice->status->value],
            );

            return;
        }

        $counts = $validator->validateInvoice($invoice);

        $invoice->refresh();

        if ($counts['mismatches'] > 0) {
            broadcast(new PriceVarianceDetected(
                invoice: $invoice,
                mismatchCount: $counts['mismatches'],
                totalVariance: (int) $invoice->total_variance,
                lines: $this->varianceLines($invoice),
            ));
        }

        Log::channel('invoices')->info(
            "PriceValidationJob: Invoice #{$invoice->id} -> {$invoice->status->value}",
            ['invoice_id' => $invoice->id, 'total_variance' => (int) $invoice->total_variance, ...$counts],
        );
    }

    /**
     * Price-mismatch lines, largest overcharge first — for the broadcast payload
     * and the Review Center ordering.
     *
     * @return array<int,array{line_id:int,item_id:int|null,billed_price:int,contract_price:int,variance_amount:int}>
     */
    private function varianceLines(Invoice $invoice): array
    {
        return $invoice->lines()
            ->where('status', LineStatus::PriceMismatch->value)
            ->orderByDesc('variance_amount')
            ->get()
            ->map(fn ($l) => [
                'line_id'         => $l->id,
                'item_id'         => $l->item_id,
                'billed_price'    => (int) $l->billed_price,
                'contract_price'  => (int) $l->expected_price, // per billed unit, like billed_price
                'variance_amount' => (int) $l->variance_amount,
            ])
            ->all();
    }

    /**
     * All retries exhausted — any lines left in matched without a resolved price
     * are routed to review so they don't read as "price validated".
     */
    public function failed(?Throwable $exception): void
    {
        Log::channel('invoices')->error("PriceValidationJob: failed for Invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();
        if ($invoice === null) return;

        foreach ($invoice->lines()->where('status', LineStatus::Matched->value)->whereNull('resolved_price')->get() as $line) {
            $line->setRelation('invoice', $invoice);
            $line->transitionTo(
                LineStatus::ReviewNeeded,
                metadata: ['stage' => 'price_validation', 'error' => $exception?->getMessage()],
                attributes: ['mismatch_reason' => 'price_validation_failed'],
            );
        }
    }
}
