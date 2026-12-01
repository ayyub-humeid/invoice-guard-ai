<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PriceValidationService — Session 9 (price validation engine)
 *
 * Runs AFTER item matching (Session 8). For a line with a confirmed item it
 * looks up the agreed contract price valid on the INVOICE DATE (CLAUDE.md rule 4)
 * via {@see ContractPriceResolver} and compares it against what the vendor billed.
 *
 * Contract prices are per item BASE unit; invoice prices are per BILLED unit
 * (carton, sack...). The unit is converted first (CLAUDE.md rule 5):
 * the billed unit price is compared with contract price x conversion factor.
 *
 * Outcomes written onto the LINE (CLAUDE.md rule 3 — status lives on lines):
 *
 *   no conversion for the unit -> uom_mismatch   (nothing is compared)
 *   no contract price          -> no_contract    (mismatch_reason classifies why)
 *   billed === expected        -> matched        (variance 0)
 *   billed !== expected        -> price_mismatch
 *
 * Unconfirmed lines (review_needed, not_found) are SKIPPED.
 * Lines with a human decision (approved, rejected, held) are also skipped.
 * Confirming an item, changing its unit conversions, or changing a vendor's
 * contracts re-runs this check.
 *
 * Stored on the line:
 *   resolved_price  contract price per base unit
 *   expected_price  contract price per billed unit
 *   variance_amount (billed - expected) x quantity, for the whole line
 *                   > 0 overcharge, < 0 undercharge
 */
class PriceValidationService
{
    /** Line statuses this service may overwrite. */
    private const PRICEABLE = [
        LineStatus::Pending,        // = "item just confirmed, not priced yet"
        LineStatus::Matched,
        LineStatus::PriceMismatch,
        LineStatus::NoContract,
        LineStatus::UomMismatch,    // re-checked once the conversion exists
    ];

    public function __construct(
        private readonly ContractPriceResolver $resolver,
    ) {}

    /**
     * Validate every priceable line on the invoice.
     *
     * @return array{matched:int, mismatches:int, no_contract:int, skipped:int}
     */
    public function validateInvoice(Invoice $invoice): array
    {
        $counts = ['matched' => 0, 'mismatches' => 0, 'no_contract' => 0, 'skipped' => 0];

        foreach ($invoice->lines()->get() as $line) {
            $line->setRelation('invoice', $invoice);

            $outcome = $this->validate($line);

            match ($outcome) {
                LineStatus::Matched       => $counts['matched']++,
                LineStatus::PriceMismatch => $counts['mismatches']++,
                LineStatus::NoContract    => $counts['no_contract']++,
                default                   => $counts['skipped']++,
            };
        }

        Log::channel('invoices')->info("PriceValidationService: invoice #{$invoice->id} validated", [
            'invoice_id' => $invoice->id,
            ...$counts,
        ]);

        return $counts;
    }

    /**
     * Price-check one line.
     *
     * Only runs when the line has a confirmed item AND is in a priceable status.
     * Review_needed / not_found / approved / rejected / held are left untouched
     * (CLAUDE.md: never price-check an unconfirmed item).
     *
     * @return LineStatus|null the resulting status, or null if the line was skipped
     */
    public function validate(InvoiceLine $line): ?LineStatus
    {
        if ($line->item_id === null || ! in_array($line->status, self::PRICEABLE, true)) {
            return null;
        }

        return DB::transaction(function () use ($line): ?LineStatus {
            // Locked re-read: a decision made since the line was loaded must not be overwritten.
            $current = InvoiceLine::query()->lockForUpdate()->find($line->getKey());

            if ($current === null || ! in_array($current->status, self::PRICEABLE, true)) {
                return null;
            }

            $line->setRawAttributes($current->getAttributes(), true);
            $line->load('item'); // the item may have just changed

            $invoice = $line->invoice;
            $factor  = $line->item?->toBaseUnits(1.0, (string) $line->uom);

            if ($factor === null) {
                $this->markUnpriced($line, LineStatus::UomMismatch, 'uom_conversion_missing');
            } else {
                $this->comparePrice($line, $invoice, $factor);
            }

            // Only overcharges are totalled: an undercharge must not hide one.
            $invoice->update([
                'total_variance' => (int) $invoice->lines()->where('variance_amount', '>', 0)->sum('variance_amount'),
            ]);

            return $line->status;
        });
    }

    /** Re-check every undecided line of an item, e.g. after its unit conversions change. */
    public function revalidateItem(int $itemId): void
    {
        $this->revalidate(InvoiceLine::query()->where('item_id', $itemId));
    }

    /** Re-check every undecided line of a vendor, e.g. after its contracts change. */
    public function revalidateVendor(int $vendorId): void
    {
        $this->revalidate(InvoiceLine::query()->whereHas(
            'invoice',
            fn (Builder $invoice) => $invoice->where('vendor_id', $vendorId),
        ));
    }

    private function revalidate(Builder $lines): void
    {
        $lines
            ->with('invoice')
            ->whereNotNull('item_id')
            ->whereIn('status', array_map(fn (LineStatus $s) => $s->value, self::PRICEABLE))
            ->chunkById(100, function ($lines): void {
                foreach ($lines as $line) {
                    $this->validate($line);
                }
            });
    }

    private function comparePrice(InvoiceLine $line, Invoice $invoice, float $factor): void
    {
        $vendorId    = $invoice->vendor_id;
        $invoiceDate = $invoice->invoice_date;  // Carbon|null (date cast)
        $qtyBase     = (float) $line->quantity_in_base_uom;

        $contractPrice = ($vendorId === null || $invoiceDate === null)
            ? null
            : $this->resolver->resolve($vendorId, (int) $line->item_id, $invoiceDate, $qtyBase);

        if ($contractPrice === null) {
            $reason = ($vendorId === null || $invoiceDate === null)
                ? 'no_contract'
                : $this->classifyUnresolvedReason($vendorId, (int) $line->item_id, $invoiceDate->toDateString(), $qtyBase);

            $this->markUnpriced($line, LineStatus::NoContract, $reason);

            return;
        }

        $billed     = (int) $line->billed_price;
        $expected   = $contractPrice * $factor;          // per billed unit
        $difference = $billed - $expected;
        $matches    = abs($difference) < 0.5;            // equal to the nearest minor unit
        $variance   = $matches ? 0 : (int) round($difference * (float) $line->quantity);
        $status     = $matches ? LineStatus::Matched : LineStatus::PriceMismatch;
        $changed    = $line->status !== $status
            || $line->resolved_price !== $contractPrice
            || $line->variance_amount !== $variance;

        $line->transitionTo(
            $status,
            metadata: [
                'stage'           => 'price_validation',
                'contract_price'  => $contractPrice,
                'uom_factor'      => $factor,
                'billed_price'    => $billed,
                'variance_amount' => $variance,
            ],
            attributes: [
                'mismatch_reason' => $matches ? null : 'price_variance',
                'resolved_price'  => $contractPrice,
                'expected_price'  => (int) round($expected),
                'variance_amount' => $variance,
            ],
            // A matching price keeps the line "matched": record it as its own step, not a second "line matched".
            // A re-run that changes nothing still writes nothing.
            eventType: $matches && $changed ? 'price_validated' : null,
        );
    }

    private function markUnpriced(InvoiceLine $line, LineStatus $status, string $reason): void
    {
        $line->transitionTo(
            $status,
            metadata: ['stage' => 'price_validation', 'reason' => $reason, 'uom' => $line->uom],
            attributes: [
                'mismatch_reason' => $reason,
                'resolved_price'  => null,
                'expected_price'  => null,
                'variance_amount' => 0,
            ],
        );
    }

    /**
     * The resolver only returns int|null — it never says *why* a price was
     * missing. Re-walk the same 3-table lookup to classify the null so the
     * Review Center can tell the user what to fix.
     */
    private function classifyUnresolvedReason(int $vendorId, int $itemId, string $dateString, float $qtyBase): string
    {
        if (! Contract::where('vendor_id', $vendorId)->exists()) {
            return 'no_contract';
        }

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
            return 'no_contract';
        }

        if (! $contractLine->tiers()->where('min_qty', '<=', $qtyBase)->exists()) {
            return 'qty_below_contract_minimum';
        }

        return 'no_contract';
    }

    /**
     * Reporting hook: total overcharge per vendor across all invoices.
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
