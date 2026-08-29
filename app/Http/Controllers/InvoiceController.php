<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function index(Request $request): Response
    {
        return Inertia::render('Invoices/Index', [
            'invoices' => $this->invoiceService->list(
                search: $request->query('search'),
                status: $request->query('status'),
                perPage: 20,
            ),
            'filters' => $request->only('search', 'status'),
        ]);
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
                'files' => ['required', 'array', 'min:1', 'max:20'],
                'files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'], // 10MB
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('Upload validation failed', [
                'errors' => $e->errors(),
                'request_files' => $request->allFiles(),
                'request_data' => $request->all(),
            ]);
            throw $e;
        }

        $this->invoiceService->upload($request->file('files'));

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
