<?php

namespace App\Http\Controllers;

use App\Exceptions\OverReceiptException;
use App\Http\Requests\Invoice\ReceiveGoodsRequest;
use App\Models\Invoice;
use App\Services\InventoryService;
use App\Services\ReceivingService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class InvoiceReceivingController extends Controller
{
    public function __construct(
        private readonly ReceivingService $receiving,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * POST invoices/{invoice}/receive
     */
    public function store(ReceiveGoodsRequest $request, Invoice $invoice): RedirectResponse
    {
        try {
            $this->receiving->receive(
                invoice: $invoice,
                actor: $request->user(),
                lines: $request->validated('lines'),
                receivedAt: $request->receivedAt(),
                note: $request->validated('note'),
                idempotencyKey: $request->validated('idempotency_key'),
                confirmOver: $request->boolean('confirm_over'),
            );

            $this->inventory->invalidate();

            return redirect()->back()->with('success', __('app.invoices.receiving.posted'));
        } catch (OverReceiptException $e) {
            // A separate key, so the screen can offer to confirm the extra quantity.
            return redirect()->back()->withErrors(['over_receipt' => $e->getMessage()]);
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['receiving' => $e->getMessage()]);
        }
    }
}
