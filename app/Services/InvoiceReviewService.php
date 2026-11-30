<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Collection;

/** Read model of the Review Center: lines with their evidence, and the invoice summary. */
class InvoiceReviewService
{
    public function __construct(private readonly ReceivingService $receiving) {}

    /** Every line with the contract evidence behind it and its receiving status. */
    public function lines(Invoice $invoice): Collection
    {
        return $invoice->lines->map(fn (InvoiceLine $line) => [
            ...$line->toArray(),
            'evidence'         => $this->evidence($line, $invoice),
            'receiving_status' => $this->receiving->lineReceivingStatus($line),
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

        $date = $invoice->invoice_date->toDateString();

        $contract = Contract::where('vendor_id', $invoice->vendor_id)
            ->where('valid_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->orderByDesc('valid_from')
            ->first();

        $contractLine = $contract?->lines()->where('item_id', $line->item_id)->first();

        if ($contractLine === null) {
            return null;
        }

        $item    = $line->item;
        $qtyBase = $line->quantity_in_base_uom; // null without a unit conversion

        $tier = $qtyBase === null ? null : $contractLine->tiers()
            ->where('min_qty', '<=', $qtyBase)
            ->orderByDesc('min_qty')
            ->first();

        return [
            'contract_id'       => $contract->id,
            'contract_number'   => $contract->contract_number,
            'valid_from'        => $contract->valid_from?->toDateString(),
            'valid_to'          => $contract->valid_to?->toDateString(),
            'tier_min_qty'      => $tier?->min_qty,
            'tier_agreed_price' => $tier?->agreed_price,
            'uom_factor'        => $item?->toBaseUnits(1.0, $line->uom),
            'uom_from'          => $line->uom,
            'uom_to'            => $item?->base_uom,
            'match_method'      => $line->mismatch_reason,
            'confidence'        => (float) $line->confidence,
        ];
    }
}
