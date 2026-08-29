<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Facades\Log;

/**
 * PriceValidationService — Session 9 (price validation engine)
 *
 * Runs AFTER item matching (Session 8): every line handed here already resolves
 * to a catalog item. For each such line it looks up the agreed contract price
 * valid on the INVOICE DATE (CLAUDE.md rule 4) via {@see ContractPriceResolver}
 * — a contracts → contract_lines → contract_line_tiers lookup — and compares it
 * against what the vendor billed.
 *
 * Outcomes, written onto the LINE (CLAUDE.md rule 3 — status lives on lines):
 *
 *   no contract price   → review_needed  (reason classifies why: no_contract |
 *                         no_active_contract | qty_below_contract_minimum)
 *   billed === contract → matched        (variance 0, event: price_validated)
 *   billed !== contract → price_mismatch (variance = billed − contract,
 *                         event: price_mismatch_detected)
 *
 * Variance sign convention (Session 9): variance_amount = billed − contract.
 *   > 0  vendor OVER-billed → overcharge, flag red in the Review Center
 *   < 0  vendor under-billed → rare, logged but not flagged
 *
 * Every line outcome appends an invoice_events row (CLAUDE.md rule 7). Deriving
 * the invoice status and broadcasting is the caller's job ({@see \App\Jobs\PriceValidationJob}).
 */
class PriceValidationService
{
    public function __construct(
        private readonly ContractPriceResolver $resolver,
    ) {}

    /**
     * Validate every matched line on the invoice against its contract price.
     *
     * @return array{matched:int, mismatches:int, review_needed:int}
     */
    public function validate(Invoice $invoice): array
    {
        $counts = ['matched' => 0, 'mismatches' => 0, 'review_needed' => 0];

        // Snapshot the invoice status for the audit rows — the invoice status is
        // not changed here, only the lines are.
        $invoiceStatus = $invoice->status->value;
        $vendorId      = $invoice->vendor_id;
        $invoiceDate   = $invoice->invoice_date; // Carbon|null (date cast)

        $lines = $invoice->lines()
            ->where('status', LineStatus::Matched->value)
            ->get();

        foreach ($lines as $line) {
            // Defensive: a 'matched' line with no resolved item cannot be priced.
            if ($line->item_id === null) {
                $this->flagReview($invoice, $line, 'item_unresolved', $invoiceStatus);
                $counts['review_needed']++;
                continue;
            }

            // Cannot resolve an effective-dated contract without vendor + date.
            if ($vendorId === null || $invoiceDate === null) {
                $this->flagReview($invoice, $line, 'no_contract', $invoiceStatus);
                $counts['review_needed']++;
                continue;
            }

            $qtyBase = (float) $line->quantity_in_base_uom;
            $billed  = (int) $line->billed_price;

            $contractPrice = $this->resolver->resolve(
                $vendorId,
                (int) $line->item_id,
                $invoiceDate,
                $qtyBase,
            );

            // ── No contract price for this line ──────────────────────────────
            if ($contractPrice === null) {
                $reason = $this->classifyUnresolvedReason(
                    $vendorId,
                    (int) $line->item_id,
                    $invoiceDate->toDateString(),
                    $qtyBase,
                );

                $this->flagReview($invoice, $line, $reason, $invoiceStatus);
                $counts['review_needed']++;
                continue;
            }

            // ── Exact match ─────────────────────────────────────────────────
            if ($contractPrice === $billed) {
                $line->update([
                    'status'          => LineStatus::Matched,
                    'mismatch_reason' => null,
                    'resolved_price'  => $contractPrice,
                    'expected_price'  => $contractPrice,
                    'variance_amount' => 0,
                ]);

                $this->recordEvent($invoice, $line, 'price_validated', $invoiceStatus, [
                    'contract_price'  => $contractPrice,
                    'billed_price'    => $billed,
                    'variance_amount' => 0,
                ]);

                $counts['matched']++;
                continue;
            }

            // ── Price variance (over- or under-billed) ──────────────────────
            $variance = $billed - $contractPrice;

            $line->update([
                'status'          => LineStatus::PriceMismatch,
                'mismatch_reason' => 'price_variance',
                'resolved_price'  => $contractPrice,
                'expected_price'  => $contractPrice,
                'variance_amount' => $variance,
            ]);

            $this->recordEvent($invoice, $line, 'price_mismatch_detected', $invoiceStatus, [
                'contract_price'  => $contractPrice,
                'billed_price'    => $billed,
                'variance_amount' => $variance,
                'direction'       => $variance > 0 ? 'overbilled' : 'underbilled',
            ]);

            Log::channel('invoices')->info(
                "PriceValidationService: line #{$line->id} price variance {$variance} (billed {$billed} vs contract {$contractPrice})",
                [
                    'invoice_id'      => $invoice->id,
                    'line_id'         => $line->id,
                    'vendor_id'       => $vendorId,
                    'item_id'         => $line->item_id,
                    'variance_amount' => $variance,
                ],
            );

            $counts['mismatches']++;
        }

        Log::channel('invoices')->info("PriceValidationService: invoice #{$invoice->id} validated", [
            'invoice_id'     => $invoice->id,
            'vendor_id'      => $vendorId,
            'matched'        => $counts['matched'],
            'mismatches'     => $counts['mismatches'],
            'review_needed'  => $counts['review_needed'],
            'total_variance' => (int) $invoice->lines()->sum('variance_amount'),
        ]);

        return $counts;
    }

    /**
     * Flag a line for the Review Center: no usable contract price.
     */
    private function flagReview(Invoice $invoice, InvoiceLine $line, string $reason, string $invoiceStatus): void
    {
        $line->update([
            'status'          => LineStatus::ReviewNeeded,
            'mismatch_reason' => $reason,
            'resolved_price'  => null,
            'expected_price'  => null,
            'variance_amount' => 0,
        ]);

        $this->recordEvent($invoice, $line, 'price_review_flagged', $invoiceStatus, [
            'reason' => $reason,
        ]);
    }

    /**
     * The resolver only returns int|null — it never says *why* a price was
     * missing. Re-walk the same 3-table lookup it uses to classify the null so
     * the Review Center can tell the user what to fix.
     */
    private function classifyUnresolvedReason(int $vendorId, int $itemId, string $dateString, float $qtyBase): string
    {
        if (! Contract::where('vendor_id', $vendorId)->exists()) {
            return 'no_contract';
        }

        // Same active-contract predicate as ContractPriceResolver.
        $contract = Contract::where('vendor_id', $vendorId)
            ->where('valid_from', '<=', $dateString)
            ->where(function ($q) use ($dateString) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $dateString);
            })
            ->orderByDesc('valid_from')
            ->first();

        if (! $contract) {
            return 'no_active_contract';
        }

        $contractLine = $contract->lines()->where('item_id', $itemId)->first();

        if (! $contractLine) {
            // Vendor has an active contract, but this item is not on it.
            return 'no_contract';
        }

        $tierMatches = $contractLine->tiers()
            ->where('min_qty', '<=', $qtyBase)
            ->exists();

        if (! $tierMatches) {
            return 'qty_below_contract_minimum';
        }

        return 'no_contract';
    }

    private function recordEvent(
        Invoice $invoice,
        InvoiceLine $line,
        string $eventType,
        string $invoiceStatus,
        array $metadata = [],
    ): void {
        $invoice->events()->create([
            'actor_id'    => null,
            'event_type'  => $eventType,
            'from_status' => $invoiceStatus,
            'to_status'   => $invoiceStatus,
            'metadata'    => array_merge([
                'line_id' => $line->id,
                'item_id' => $line->item_id,
            ], $metadata),
            'created_at'  => now(),
        ]);
    }

    /**
     * Reporting hook (Day 4+): total overcharge per vendor across all invoices.
     * Only positive variances (vendor over-billed) are summed.
     *
     * @return array<int,int> vendor_id => total overcharge in minor units
     */
    public static function vendorOverchargeTotals(): array
    {
        return InvoiceLine::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_lines.invoice_id')
            ->where('invoice_lines.variance_amount', '>', 0)
            ->groupBy('invoices.vendor_id')
            ->selectRaw('invoices.vendor_id, SUM(invoice_lines.variance_amount) AS total')
            ->pluck('total', 'vendor_id')
            ->map(fn ($v) => (int) $v)
            ->toArray();
    }
}
