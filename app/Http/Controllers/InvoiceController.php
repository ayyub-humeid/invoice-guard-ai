<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\ListInvoicesRequest;
use App\Http\Requests\Invoice\MoveInvoicesRequest;
use App\Http\Requests\Invoice\UploadInvoicesRequest;
use App\Models\Batch;
use App\Models\Invoice;
use App\Services\BatchService;
use App\Services\InvoiceService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller — all business logic delegated to InvoiceService.
 * Per CLAUDE.md rule 9: controllers return Inertia::render(), no business logic.
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {
    }

    public function index(ListInvoicesRequest $request, BatchService $batches): Response
    {
        $search   = $request->query('search');
        $batch    = $request->batchFilter();
        $selected = is_int($batch) ? Batch::with('creator:id,name')->findOrFail($batch) : null;

        return Inertia::render('Invoices/Index', [
            'invoices'      => $this->invoiceService->list($search, $batch, $request->query('view')),
            'viewCounts'    => $this->invoiceService->viewCounts($search, $batch),
            'totals'        => $this->invoiceService->batchTotals(),
            'batches'       => $batches->sidebar($request->query('batch_search'), $selected?->id),
            'selectedBatch' => $selected ? [...$selected->toArray(), 'metrics' => $selected->metrics()] : null,
            'filters'       => $request->only('search', 'batch', 'view', 'batch_search'),
        ]);
    }

    public function moveBatch(MoveInvoicesRequest $request, BatchService $batches): RedirectResponse
    {
        try {
            $batches->moveInvoices($request->validated('invoice_ids'), $request->targetBatch(), $request->user());
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['batch' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', __('app.invoices.moved'));
    }

    public function store(UploadInvoicesRequest $request): RedirectResponse
    {
        $this->invoiceService->upload($request->file('files'), $request->batchId());

        return redirect()->back()->with('success', __('app.invoices.uploaded'));
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load(['vendor', 'lines.item', 'events' => fn($q) => $q->orderByDesc('created_at')]);

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    public function retry(Invoice $invoice): RedirectResponse
    {
        $this->invoiceService->retryExtraction($invoice);

        return redirect()->back()->with('success', __('app.invoices.retry_started'));
    }
}
