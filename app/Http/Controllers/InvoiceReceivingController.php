<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InventoryService;
use App\Services\ReceivingService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoiceReceivingController extends Controller
{
    public function __construct(
        private readonly ReceivingService $receiving,
        private readonly InventoryService $inventory,
    ) {}

    /**
     * POST invoices/{invoice}/receive
     */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('receive-goods');

        $data = $request->validate([
            'received_at'           => 'nullable|date',
            'note'                  => 'nullable|string|max:1000',
            'lines'                 => 'required|array|min:1',
            'lines.*.invoice_line_id' => 'required|integer',
            'lines.*.received_qty'  => 'required|numeric|min:0',
            'lines.*.damaged_qty'   => 'nullable|numeric|min:0',
            'lines.*.note'          => 'nullable|string|max:500',
        ]);

        try {
            $this->receiving->receive(
                invoice: $invoice,
                actor:   $request->user(),
                lines:   $data['lines'],
                receivedAt: isset($data['received_at']) ? Carbon::parse($data['received_at']) : null,
                note:    $data['note'] ?? null,
            );

            $this->inventory->invalidate();

            return redirect()->back()->with('success', __('invoices.receiving.posted'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['receiving' => $e->getMessage()]);
        }
    }
}
