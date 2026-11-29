<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
use App\Services\ItemMatchingService;
use App\Services\ReceivingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceReviewController extends Controller
{
    public function __construct(
        private readonly ItemMatchingService $matching,
        private readonly ReceivingService $receiving,
    ) {}

    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'vendor',
            'lines.item',
            'events' => fn($q) => $q->orderByDesc('created_at'),
        ]);

        $linesData = $invoice->lines->map(function (InvoiceLine $line) use ($invoice) {
            $evidence = $this->buildEvidence($line, $invoice);
            $receivingStatus = $this->receiving->lineReceivingStatus($line);

            return [
                ...$line->toArray(),
                'evidence' => $evidence,
                'receiving_status' => $receivingStatus,
            ];
        });

        $totalOvercharge = $invoice->lines
            ->where('variance_amount', '>', 0)
            ->sum('variance_amount');

        $allMatched = $invoice->lines->every(
            fn(InvoiceLine $l) => $l->status->value === 'matched'
        );

        // permission , the user must be aothorized to approve lines or confirm matches to see the buttons in the UI
        $canApprove = Gate::allows('approve-lines');
        $canConfirmMatch = Gate::allows('confirm-match');

        return Inertia::render('Invoices/Review', [
            'invoice' => $invoice->only(self::InvoiceOnlyFields()),
            'vendor' => $invoice->vendor,
            'lines' => $linesData,
            'events' => $invoice->events,
            'totalOvercharge' => (int) $totalOvercharge,
            'allPricesMatch' => $allMatched && $invoice->lines->isNotEmpty(),
            'canApprove' => $canApprove,
            'canConfirmMatch' => $canConfirmMatch,
        ]);
    }
    // organize the code
    private static function InvoiceOnlyFields(): array
    {
        return [
            'id',
            'vendor_id',
            'invoice_number',
            'invoice_date',
            'currency',
            'total_amount',
            'total_variance',
            'file_path',
            'original_filename',
            'status',
        ];
    }

    //filter items by name or sku, return json response

    public function searchItems(Request $request): JsonResponse
    {
        $query = $request->query('q', '');

        $items = Item::query()
            ->where('name', 'ilike', "%{$query}%")
            ->orWhere('sku', 'ilike', "%{$query}%")
            ->limit(20)
            ->get(['id', 'name', 'sku', 'base_uom']);

        return response()->json($items);
    }

    // confirm match for a line, the user must be authorized to confirm matches

    public function confirmMatch(Request $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        abort_unless($line->invoice_id === $invoice->id, 404);
        Gate::authorize('confirm-match');

        $data = $request->validate([
            'item_id' => 'required|exists:items,id',
        ]);

        try {
            $this->matching->confirmMatch($line, (int) $data['item_id'], $request->user()->id);

            return redirect()->back()->with('success', __('app.review.item_confirmed'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['confirm' => $e->getMessage()]);
        }
    }

    private function buildEvidence(InvoiceLine $line, Invoice $invoice): ?array
    {
        if ($line->item_id === null || $invoice->vendor_id === null) {
            return null;
        }

        $invoiceDate = $invoice->invoice_date;
        if ($invoiceDate === null) {
            return null;
        }

        $dateString = $invoiceDate->toDateString();

        $contract = Contract::where('vendor_id', $invoice->vendor_id)
            ->where('valid_from', '<=', $dateString)
            ->where(function ($q) use ($dateString) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $dateString);
            })
            ->orderByDesc('valid_from')
            ->first();

        if (!$contract) {
            return null;
        }

        $contractLine = $contract->lines()->where('item_id', $line->item_id)->first();
        if (!$contractLine) {
            return null;
        }

        $qtyBase = (float) $line->quantity_in_base_uom;
        $tier = $contractLine->tiers()
            ->where('min_qty', '<=', $qtyBase)
            ->orderByDesc('min_qty')
            ->first();

        $item = $line->item;
        $uom = $line->uom;
        $factor = $item?->toBaseUnits(1.0, $uom);

        return [
            'contract_id' => $contract->id,
            'contract_number' => $contract->contract_number,
            'valid_from' => $contract->valid_from,
            'valid_to' => $contract->valid_to,
            'tier_min_qty' => $tier?->min_qty,
            'tier_agreed_price' => $tier?->agreed_price,
            'uom_factor' => $factor,
            'uom_from' => $uom,
            'uom_to' => $item?->base_uom,
            'match_method' => $line->mismatch_reason,
            'confidence' => (float) $line->confidence,
        ];
    }
}
