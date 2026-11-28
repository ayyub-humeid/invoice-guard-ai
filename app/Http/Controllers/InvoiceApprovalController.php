<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Services\ApprovalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Thin: per CLAUDE.md rule 9 all logic lives in {@see ApprovalService}.
 */
class InvoiceApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approval) {}

    public function approve(Request $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        $this->authorizeLine($invoice, $line);
        Gate::authorize('approve-lines');

        $data = $request->validate(['reason' => 'nullable|string|max:500']);

        return $this->run(fn () => $this->approval->approveLine($line, $request->user(), $data['reason'] ?? null));
    }

    public function hold(Request $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        $this->authorizeLine($invoice, $line);
        Gate::authorize('approve-lines');

        $data = $request->validate(['reason' => 'required|string|max:500']);

        return $this->run(fn () => $this->approval->holdLine($line, $request->user(), $data['reason']));
    }

    public function reject(Request $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        $this->authorizeLine($invoice, $line);
        Gate::authorize('approve-lines');

        $data = $request->validate([
            'reason'  => 'required|string|max:500',
            'confirm' => 'required|accepted',
        ]);

        return $this->run(fn () => $this->approval->rejectLine($line, $request->user(), $data['reason']));
    }

    public function approveAllMatched(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('approve-lines');

        $approved = $this->approval->approveAllMatched($invoice, $request->user());

        return redirect()->back()->with(
            'success',
            $approved === 0
                ? __('invoices.approval.no_matched_lines')
                : __('invoices.approval.bulk_approved', ['count' => $approved]),
        );
    }

    private function authorizeLine(Invoice $invoice, InvoiceLine $line): void
    {
        abort_unless($line->invoice_id === $invoice->id, 404);
    }

    private function run(callable $action): RedirectResponse
    {
        try {
            $action();

            return redirect()->back()->with('success', __('invoices.approval.success'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['approval' => $e->getMessage()]);
        }
    }
}
