<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function stats(): array
    {
        $actionStatuses = array_map(
            fn (InvoiceStatus $s) => $s->value,
            [
                InvoiceStatus::NeedsReview,
                InvoiceStatus::Matched,
                InvoiceStatus::PartiallyApproved,
                InvoiceStatus::OnHold,
                InvoiceStatus::DuplicateSuspect,
                InvoiceStatus::ExtractionFailed,
            ],
        );

        $exceptionStatuses = collect(LineStatus::cases())
            ->filter->isException()
            ->map->value
            ->all();

        return [
            'review_queue'       => Invoice::whereIn('status', $actionStatuses)->count(),
            'exception_lines'    => InvoiceLine::whereIn('status', $exceptionStatuses)->count(),
            'total_overcharges'  => (int) InvoiceLine::where('variance_amount', '>', 0)->sum('variance_amount'),
            'items_in_stock'     => Item::whereHas('stockMovements')->count(),
        ];
    }

    public function pipeline(): array
    {
        $views = InvoiceStatus::workViews();

        return [
            'processing' => Invoice::whereIn('status', $views['processing'])->count(),
            'action'     => Invoice::whereIn('status', $views['action'])->count(),
            'done'       => Invoice::whereIn('status', $views['done'])->count(),
        ];
    }

    public function recentActionInvoices(int $limit = 8): array
    {
        $actionStatuses = InvoiceStatus::workViews()['action'];

        return Invoice::query()
            ->whereIn('status', $actionStatuses)
            ->with('vendor:id,name')
            ->withCount(['lines as flagged_lines_count' => fn ($q) => $q->whereIn(
                'status',
                collect(LineStatus::cases())->filter->isException()->map->value->all(),
            )])
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (Invoice $inv) => [
                'id'               => $inv->id,
                'invoice_number'   => $inv->invoice_number,
                'vendor_name'      => $inv->vendor?->name,
                'status'           => $inv->status->value,
                'total_amount'     => $inv->total_amount,
                'total_variance'   => $inv->total_variance,
                'currency'         => $inv->currency,
                'flagged_lines'    => $inv->flagged_lines_count,
                'invoice_date'     => $inv->invoice_date?->toDateString(),
                'created_at'       => $inv->created_at->toIso8601String(),
            ])
            ->all();
    }
}
