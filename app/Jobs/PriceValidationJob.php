<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Events\InvoiceStatusChanged;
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
 * Pipeline position:  (matched | needs_review) -> [price validation] -> (pending_approval | needs_review)
 *
 * Dispatched by ItemMatchingJob once every line resolves to a catalog item.
 *
 *   1. Run PriceValidationService::validate() — resolves each matched line's
 *      contract price valid on the INVOICE DATE (contracts -> contract_lines ->
 *      contract_line_tiers) and writes status / variance_amount / resolved_price
 *      plus an invoice_events row per line (CLAUDE.md rule 7).
 *   2. Derive the invoice status from the resulting line statuses (rule 3):
 *        all lines matched            -> pending_approval  (ready for human approval)
 *        any price_mismatch / review  -> needs_review      (variance or missing contract)
 *   3. Broadcast InvoiceStatusChanged; if variances were found also emit
 *      PriceVarianceDetected so the frontend lights up the variance badge.
 *
 * Nothing posts to the stock ledger here — approval is a separate human step
 * (CLAUDE.md rule 8).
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

        // Guard: only run out of matched / needs_review (or a retried run).
        if (! in_array($invoice->status, [InvoiceStatus::Matched, InvoiceStatus::NeedsReview], true)) {
            Log::channel('invoices')->info(
                "PriceValidationJob: Invoice #{$invoice->id} at {$invoice->status->value}, skipping.",
                ['invoice_id' => $invoice->id, 'status' => $invoice->status->value],
            );

            return;
        }

        // 1. Validate every matched line against its contract price.
        $counts = $validator->validate($invoice);

        // 2. Derive the invoice status from the resulting line statuses.
        $invoice->load('lines');

        $hasFlags = $invoice->lines
            ->map(fn ($l) => $l->status instanceof LineStatus ? $l->status : LineStatus::from($l->status))
            ->contains(fn (LineStatus $s) => $s->isMismatch());

        $target = $hasFlags ? InvoiceStatus::NeedsReview : InvoiceStatus::PendingApproval;

        $totalVariance = (int) $invoice->lines()->sum('variance_amount');
        $invoice->update(['total_variance' => $totalVariance]);

        // 3. Move the invoice (transitionTo writes the event + broadcasts). A
        //    needs_review -> needs_review "move" is a no-op transition, so just
        //    re-broadcast the current state in that case.
        if ($invoice->status !== $target) {
            $invoice->transitionTo($target, metadata: [
                'stage'          => 'price_validation',
                'matched'        => $counts['matched'],
                'mismatches'     => $counts['mismatches'],
                'review_needed'  => $counts['review_needed'],
                'total_variance' => $totalVariance,
            ]);
        } else {
            broadcast(new InvoiceStatusChanged($invoice));
        }

        // 4. Variance badge / Review Center routing signal.
        if ($counts['mismatches'] > 0) {
            broadcast(new PriceVarianceDetected(
                invoice: $invoice,
                mismatchCount: $counts['mismatches'],
                totalVariance: $totalVariance,
                lines: $this->varianceLines($invoice),
            ));
        }

        Log::channel('invoices')->info(
            "PriceValidationJob: Invoice #{$invoice->id} -> {$target->value}",
            [
                'invoice_id'     => $invoice->id,
                'matched'        => $counts['matched'],
                'mismatches'     => $counts['mismatches'],
                'review_needed'  => $counts['review_needed'],
                'total_variance' => $totalVariance,
            ],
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
                'contract_price'  => (int) $l->resolved_price,
                'variance_amount' => (int) $l->variance_amount,
            ])
            ->all();
    }

    /**
     * All retries exhausted — leave the invoice visible for a human rather than
     * stuck mid-validation.
     */
    public function failed(?Throwable $exception): void
    {
        Log::channel('invoices')->error("PriceValidationJob: failed for Invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        if ($invoice?->status === InvoiceStatus::Matched) {
            try {
                $invoice->transitionTo(
                    InvoiceStatus::NeedsReview,
                    metadata: ['error' => $exception?->getMessage(), 'stage' => 'price_validation'],
                );
            } catch (Throwable $e) {
                Log::channel('invoices')->error('PriceValidationJob: could not transition to needs_review', [
                    'invoice_id' => $invoice->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }
    }
}
