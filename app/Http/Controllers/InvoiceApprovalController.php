<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\ApproveLineRequest;
use App\Http\Requests\Invoice\HoldLineRequest;
use App\Http\Requests\Invoice\RejectLineRequest;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Services\ApprovalService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Thin: per CLAUDE.md rule 9 all logic lives in {@see ApprovalService}.
 * The line routes are scoped, so a line from another invoice is a 404.
 */
class InvoiceApprovalController extends Controller
{
    public function __construct(private readonly ApprovalService $approval) {}

    public function approve(ApproveLineRequest $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        return $this->run(fn () => $this->approval->approveLine($line, $request->user(), $request->validated('reason')));
    }

    public function hold(HoldLineRequest $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        return $this->run(fn () => $this->approval->holdLine($line, $request->user(), $request->validated('reason')));
    }

    public function reject(RejectLineRequest $request, Invoice $invoice, InvoiceLine $line): RedirectResponse
    {
        return $this->run(fn () => $this->approval->rejectLine($line, $request->user(), $request->validated('reason')));
    }

    public function approveAllMatched(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('approve-lines');

        $approved = $this->approval->approveAllMatched($invoice, $request->user());

        if ($approved === 0) {
            return redirect()->back()->withErrors([
                'approval' => __('app.invoices.approval.no_matched_lines'),
            ]);
        }

        return redirect()->back()->with(
            'success',
            __('app.invoices.approval.bulk_approved', ['count' => $approved]),
        );
    }

    private function run(callable $action): RedirectResponse
    {
        try {
            $action();

            return redirect()->back()->with('success', __('app.invoices.approval.success'));
        } catch (DomainException $e) {
            return redirect()->back()->withErrors(['approval' => $e->getMessage()]);
        }
    }
}
