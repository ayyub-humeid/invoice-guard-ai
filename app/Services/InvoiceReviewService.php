<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Collection;

/** Read model of the Review Center: lines with their evidence, and the invoice summary. */
class InvoiceReviewService
{
    public function __construct(
        private readonly ReceivingService $receiving,
        private readonly ContractPriceResolver $prices,
        private readonly LineUnitService $units,
    ) {}

    /** Every line with the contract evidence behind it and its receiving status. */
    public function lines(Invoice $invoice): Collection
    {
        return $invoice->lines->map(fn (InvoiceLine $line) => [
            ...$line->toArray(),
            'evidence'         => $this->evidence($line, $invoice),
            'receiving_status' => $this->receiving->lineReceivingStatus($line),
            // A line held before its item was confirmed still needs that confirmation.
            'needs_confirmation' => $line->heldWhileUnresolved(),
            'unit_choices'       => $this->units->choices($line),
        ]);
    }

    /** Sum of what the vendor billed above contract, in minor units. */
    public function totalOvercharge(Invoice $invoice): int
    {
        return (int) $invoice->lines->where('variance_amount', '>', 0)->sum('variance_amount');
    }

    public function allPricesMatch(Invoice $invoice): bool
    {
        return $invoice->lines->isNotEmpty()
            && $invoice->lines->every(fn (InvoiceLine $line) => $line->status === LineStatus::Matched);
    }

    /** The contract, price tier and unit conversion valid on the invoice date, if any. */
    private function evidence(InvoiceLine $line, Invoice $invoice): ?array
    {
        if ($line->item_id === null || $invoice->vendor_id === null || $invoice->invoice_date === null) {
            return null;
        }

        $item = $line->item;

        if ($item === null || $line->mismatch_reason === 'uom_size_ambiguous') {
            return null;
        }

        // Without a unit conversion the quantity is unknown, so no tier is claimed.
        $qtyBase  = $line->quantity_in_base_uom;
        $contract = $this->prices->resolve($invoice->vendor_id, $item, $invoice->invoice_date, $qtyBase ?? -1.0);

        if ($contract === null) {
            return null;
        }

        return [
            'contract_id'       => $contract->contractId,
            'contract_number'   => $contract->contractNumber,
            'valid_from'        => $contract->validFrom,
            'valid_to'          => $contract->validTo,
            'tier_min_qty'      => $contract->minQty,
            'tier_agreed_price' => $contract->price,
            'tier_uom'          => $contract->uom ?? $item->base_uom,
            'uom_factor'        => $item->toBaseUnits(1.0, $line->uom),
            'uom_from'          => $line->uom,
            'uom_to'            => $item->base_uom,
            'match_method'      => $line->mismatch_reason,
            'confidence'        => (float) $line->confidence,
        ];
    }
}
