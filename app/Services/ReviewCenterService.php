<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The Review Center: invoices waiting for a decision, and the decisions made.
 */
class ReviewCenterService
{
    /** Invoices a person still has to look at. */
    public const QUEUE_STATUSES = [
        InvoiceStatus::NeedsReview,
        InvoiceStatus::Matched,
        InvoiceStatus::PartiallyApproved,
        InvoiceStatus::OnHold,
        InvoiceStatus::DuplicateSuspect,
    ];

    /** Line events that record a human decision. */
    public const DECISION_EVENTS = ['line_approved', 'line_rejected', 'line_held'];

    /** Oldest first, so nothing waits forever behind newer uploads. */
    public function queue(?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return $this->queueQuery($search)
            ->with('vendor:id,name')
            ->withCount(['lines as flagged_lines_count' => fn ($q) => $q->whereIn(
                'status',
                collect(LineStatus::cases())->filter->isException()->map->value->all(),
            )])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function queueCount(?string $search): int
    {
        return $this->queueQuery($search)->count();
    }

    /** Decisions on lines, newest first, with who made them and why. */
    public function history(?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return InvoiceEvent::query()
            ->join('invoices as i', 'i.id', '=', 'invoice_events.invoice_id')
            ->leftJoin('vendors as v', 'v.id', '=', 'i.vendor_id')
            ->leftJoin('users as u', 'u.id', '=', 'invoice_events.actor_id')
            ->leftJoin('invoice_lines as l', 'l.id', '=', DB::raw("CAST(invoice_events.metadata->>'line_id' AS BIGINT)"))
            ->leftJoin('items as it', 'it.id', '=', 'l.item_id')
            ->whereIn('invoice_events.event_type', self::DECISION_EVENTS)
            ->when($search, fn ($q, $search) => $q->where(function ($q) use ($search) {
                $q->where('i.invoice_number', 'ILIKE', "%{$search}%")
                  ->orWhere('i.original_filename', 'ILIKE', "%{$search}%")
                  ->orWhere('v.name', 'ILIKE', "%{$search}%");
            }))
            ->select([
                'invoice_events.id',
                'invoice_events.event_type',
                'invoice_events.created_at',
                DB::raw("invoice_events.metadata->>'reason' AS reason"),
                'i.id as invoice_id',
                'i.invoice_number',
                'i.original_filename',
                'v.name as vendor_name',
                'u.name as actor_name',
                'it.name as item_name',
                'l.raw_item_text',
            ])
            ->orderByDesc('invoice_events.created_at')
            ->orderByDesc('invoice_events.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    private function queueQuery(?string $search): Builder
    {
        return Invoice::query()
            ->whereIn('status', array_map(fn (InvoiceStatus $s) => $s->value, self::QUEUE_STATUSES))
            ->when($search, fn ($q, $search) => $q->where(function ($q) use ($search) {
                $q->where('invoice_number', 'ILIKE', "%{$search}%")
                  ->orWhere('original_filename', 'ILIKE', "%{$search}%")
                  ->orWhereHas('vendor', fn ($v) => $v->where('name', 'ILIKE', "%{$search}%"));
            }));
    }
}
