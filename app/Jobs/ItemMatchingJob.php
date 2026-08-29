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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ItemMatchingJob — CLOSED-loop item matching pipeline (Session 8).
 *
 * Dispatched by ProcessInvoiceJob once extraction succeeds (invoice is
 * `extracted`). For every pending invoice_line it:
 *   1. matches raw text → catalog item (alias / pg_trgm / pgvector)
 *   2. resolves the contract price valid on the invoice date
 *   3. compares billed vs expected (with UOM conversion)
 *   4. sets the LINE status: matched | price_mismatch | uom_mismatch
 *      | not_found | no_contract
 * The heavy lifting lives in ItemMatchingService (CLAUDE.md rule 9); this job
 * only owns the invoice-level status transitions and their audit trail.
 *
 * Status flow (CLAUDE.md rule 3 — invoice status is DERIVED from its lines):
 *   extracted → matching → (matched | needs_review)
 *
 * Every transition writes an invoice_events row and broadcasts, via
 * Invoice::transitionTo() (CLAUDE.md rule 7).
 */
class ItemMatchingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public int $backoff = 15;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    public function handle(ItemMatchingService $matcher): void
    {
        $invoice = $this->invoice->fresh();

        // Only run from the post-extraction state. A re-dispatch that lands after
        // the invoice has moved on (approved, posted, …) is a no-op. A retry that
        // re-enters while already `matching` is allowed to proceed.
        if (! in_array($invoice->status, [InvoiceStatus::Extracted, InvoiceStatus::Matching], true)) {
            Log::channel('invoices')->info(
                "ItemMatchingJob: invoice #{$invoice->id} at {$invoice->status->value}, skipping",
                ['invoice_id' => $invoice->id, 'status' => $invoice->status->value],
            );

            return;
        }

        if ($invoice->status === InvoiceStatus::Extracted) {
            $invoice->transitionTo(InvoiceStatus::Matching);
        }

        // Match every pending line in one transaction so a mid-run failure
        // doesn't leave the invoice half-matched (the retry re-runs cleanly).
        DB::transaction(function () use ($invoice, $matcher) {
            $matcher->matchInvoice($invoice);
        });

        $this->deriveInvoiceStatus($invoice);
    }

    /**
     * Derive and persist the invoice status + total variance from its lines,
     * writing the transition to invoice_events (CLAUDE.md rule 7).
     */
    private function deriveInvoiceStatus(Invoice $invoice): void
    {
        $lines = $invoice->fresh('lines')->lines;

        $flagged   = $lines->filter(fn ($l) => $l->status->isMismatch());
        $matched   = $lines->filter(fn ($l) => $l->status === LineStatus::Matched);
        $variance  = (int) $lines->sum(fn ($l) => (int) ($l->variance_amount ?? 0));

        $target = ($lines->isEmpty() || $flagged->isNotEmpty())
            ? InvoiceStatus::NeedsReview
            : InvoiceStatus::Matched;

        $invoice->update(['total_variance' => $variance]);

        if ($invoice->status !== $target) {
            $invoice->transitionTo($target, metadata: [
                'lines_total'    => $lines->count(),
                'lines_matched'  => $matched->count(),
                'lines_flagged'  => $flagged->count(),
                'total_variance' => $variance,
            ]);
        }

        Log::channel('invoices')->info("ItemMatchingJob: invoice #{$invoice->id} → {$target->value}", [
            'invoice_id'     => $invoice->id,
            'lines_total'    => $lines->count(),
            'lines_matched'  => $matched->count(),
            'lines_flagged'  => $flagged->count(),
            'total_variance' => $variance,
        ]);
    }

    /**
     * After all retries are exhausted, route the invoice to human review with
     * the failure recorded, rather than leaving it stuck in `matching`.
     */
    public function failed(?Throwable $e): void
    {
        Log::channel('invoices')->error("ItemMatchingJob: exhausted retries for invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $e?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        if ($invoice?->status === InvoiceStatus::Matching) {
            try {
                $invoice->transitionTo(InvoiceStatus::NeedsReview, metadata: [
                    'error'  => $e?->getMessage(),
                    'reason' => 'item_matching_failed',
                ]);
            } catch (Throwable $inner) {
                Log::channel('invoices')->error('ItemMatchingJob: could not fail-over invoice status', [
                    'invoice_id' => $this->invoice->id,
                    'error'      => $inner->getMessage(),
                ]);
            }
        }
    }
}
