<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Vendor;
use App\Services\BatchService;
use Illuminate\Support\Facades\DB;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Thin controller — all business logic in {@see BatchService}.
 * Per CLAUDE.md rule 9.
 */
class BatchController extends Controller
{
    public function __construct(private readonly BatchService $batches) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Batches/Index', [
            'batches' => $this->batches->list(
                search: $request->query('search'),
                status: $request->query('status'),
                perPage: 20,
            ),
            'filters' => $request->only('search', 'status'),
            'vendors' => Vendor::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Batch $batch): Response
    {
        $batch->load(['vendor', 'creator']);

        $invoices = $batch->invoices()
            ->with('vendor')
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Batches/Show', [
            'batch'    => $batch,
            'invoices' => $invoices,
            'metrics'  => $batch->metrics(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes'       => ['nullable', 'string', 'max:5000'],
            'vendor_id'   => ['nullable', 'exists:vendors,id'],
        ]);

        $batch = $this->batches->create($data, $request->user());

        if ($request->input('return_to') === 'invoices') {
            return redirect()->route('invoices.index', ['batch' => $batch->id])
                ->with('success', __('app.batches.created'));
        }

        if ($request->boolean('redirect_to_batch')) {
            return redirect()->route('batches.show', $batch)
                ->with('success', __('app.batches.created'));
        }

        return redirect()->back()->with('success', __('app.batches.created'));
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'notes'       => ['nullable', 'string', 'max:5000'],
            'vendor_id'   => ['nullable', 'exists:vendors,id'],
        ]);

        try {
            $this->batches->update($batch, $data);

            return redirect()->back()->with('success', __('app.batches.updated'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['batch' => $e->getMessage()]);
        }
    }

    public function archive(Request $request, Batch $batch): RedirectResponse
    {
        try {
            $this->batches->archive($batch, $request->user());

            return redirect()->back()->with('success', __('app.batches.archived'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['batch' => $e->getMessage()]);
        }
    }

    public function destroy(Request $request, Batch $batch): RedirectResponse
    {
        try {
            $this->batches->delete($batch, $request->user());

            return redirect()->route('batches.index')
                ->with('success', __('app.batches.deleted'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['batch' => $e->getMessage()]);
        }
    }
}
