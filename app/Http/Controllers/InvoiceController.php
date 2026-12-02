<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\ListInvoicesRequest;
use App\Http\Requests\Invoice\MoveInvoicesRequest;
use App\Http\Requests\Invoice\UploadInvoicesRequest;
use App\Models\Batch;
use App\Models\Invoice;
use App\Services\BatchService;
use App\Services\InvoiceService;
use App\Services\ReceivingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'canDelete'     => Gate::allows('delete-invoices'),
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

    public function show(Invoice $invoice, ReceivingService $receiving): Response
    {
        $invoice->load(['vendor', 'lines.item', 'events' => fn($q) => $q->orderByDesc('created_at')]);

        return Inertia::render('Invoices/Show', [
            'invoice'    => $invoice,
            'canDelete'  => Gate::allows('delete-invoices'),
            'canReceive' => Gate::allows('receive-goods') && $receiving->hasReceivableLines($invoice),
        ]);
    }

    /**
     * Delete an invoice. Admin and Finance only; blocked after goods received.
     */
    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('delete-invoices');

        try {
            $this->invoiceService->delete($invoice, $request->user());
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['invoice' => $e->getMessage()]);
        }

        // From the detail page, we have nowhere to go back to — send to the list.
        return $request->headers->get('referer') && str_contains($request->headers->get('referer'), "/invoices/{$invoice->id}")
            ? redirect()->route('invoices.index')->with('success', __('app.invoices.deleted'))
            : redirect()->back()->with('success', __('app.invoices.deleted'));
    }

    public function retry(Invoice $invoice): RedirectResponse
    {
        $this->invoiceService->retryExtraction($invoice);

        return redirect()->back()->with('success', __('app.invoices.retry_started'));
    }

    /**
     * Stream the stored invoice file inline (authenticated).
     *
     * Uses the default filesystem disk (config/filesystems.php, FILESYSTEM_DISK).
     * Switching to S3 or another driver is a one-line env change; this code does not care.
     * 404 for unknown invoices (route binding), 404 for a missing file on the disk,
     * no directory traversal: file_path is set by the system on upload, never user input.
     */
    public function file(Invoice $invoice): StreamedResponse
    {
        abort_unless($invoice->file_path, 404, __('app.invoices.file.missing'));
        abort_unless(Storage::exists($invoice->file_path), 404, __('app.invoices.file.missing'));

        return Storage::response(
            $invoice->file_path,
            $invoice->original_filename ?? basename($invoice->file_path),
            ['Content-Disposition' => 'inline'],
        );
    }
}
