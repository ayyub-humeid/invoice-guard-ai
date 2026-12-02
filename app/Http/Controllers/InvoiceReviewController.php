<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\ChooseUnitRequest;
use App\Http\Requests\Invoice\ConfirmMatchRequest;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Services\InvoiceReviewService;
use App\Services\ItemMatchingService;
use App\Services\ItemService;
use App\Services\LineUnitService;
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
        private readonly InvoiceReviewService $review,
        private readonly ItemMatchingService $matching,
    ) {}

    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'vendor',
            'lines.item',
            'events' => fn ($q) => $q->orderByDesc('created_at'),
        ]);

        return Inertia::render('Invoices/Review', [
            'invoice'         => $invoice->only(self::invoiceOnlyFields()),
            'vendor'          => $invoice->vendor,
            'lines'           => $this->review->lines($invoice),
            'events'          => $invoice->events,
            'totalOvercharge' => $this->review->totalOvercharge($invoice),
            'allPricesMatch'  => $this->review->allPricesMatch($invoice),
            // These only show or hide buttons; each action checks its gate again.
            'canApprove'      => Gate::allows('approve-lines'),
            'canConfirmMatch' => Gate::allows('confirm-match'),
            'canReceive'      => Gate::allows('receive-goods'),
        ]);
    }

    /** Items matching a name or SKU, for the confirm-match dropdown. */
    public function searchItems(Request $request, ItemService $items): JsonResponse
    {
        return response()->json($items->search((string) $request->query('q', '')));
    }

    public function confirmMatch(ConfirmMatchRequest $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        try {
            $this->matching->confirmMatch($line, (int) $request->validated('item_id'), $request->user()->id);

            return redirect()->back()->with('success', __('app.review.item_confirmed'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['confirm' => $e->getMessage()]);
        }
    }

    public function chooseUnit(ChooseUnitRequest $request, Invoice $invoice, InvoiceLine $line, LineUnitService $units): RedirectResponse
    {
        try {
            $units->choose($line, (string) $request->validated('uom'), $request->user()->id);

            return redirect()->back()->with('success', __('app.review.unit_confirmed'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['unit' => $e->getMessage()]);
        }
    }

    private static function invoiceOnlyFields(): array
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
}
