<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Invoice;
use App\Services\BatchService;
use App\Services\InvoiceService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function index(Request $request, BatchService $batches): Response
    {
        $search = $request->query('search');
        $batch  = $request->query('batch');
        $batch  = $batch === 'none' ? 'none' : (ctype_digit((string) $batch) ? (int) $batch : null);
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

    public function moveBatch(Request $request, BatchService $batches): RedirectResponse
    {
        $data = $request->validate([
            'invoice_ids'   => ['required', 'array', 'min:1', 'max:100'],
            'invoice_ids.*' => ['integer', 'exists:invoices,id'],
            'batch_id'      => ['nullable', 'integer', 'exists:batches,id'],
        ]);

        try {
            $batches->moveInvoices(
                $data['invoice_ids'],
                isset($data['batch_id']) ? Batch::findOrFail($data['batch_id']) : null,
                $request->user(),
            );
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['batch' => $e->getMessage()]);
        }

        return redirect()->back()->with('success', __('app.invoices.moved'));
    }

    public function store(Request $request): RedirectResponse
    {
        
        \Illuminate\Support\Facades\Log::info('Upload endpoint hit', [
            'files_count' => count($request->file('files') ?? []),
            'has_files' => $request->hasFile('files'),
            'all_data' => $request->all(),
        ]);


        try {
            $request->validate([
                'files'    => ['required', 'array', 'min:1', 'max:20'],
                'files.*'  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10MB
                'batch_id' => [
                    'nullable',
                    Rule::exists('batches', 'id')->whereNot('status', BatchStatus::Archived->value),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('Upload validation failed', [
                'errors' => $e->errors(),
                'request_files' => $request->allFiles(),
                'request_data' => $request->all(),
            ]);
            throw $e;
        }

        $this->invoiceService->upload(
            $request->file('files'),
            $request->filled('batch_id') ? (int) $request->input('batch_id') : null,
        );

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
