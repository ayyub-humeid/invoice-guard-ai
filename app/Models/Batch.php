<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Enums\InvoiceStatus;
use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Batch — Session 14
 *
 * Groups related invoices (weekly upload, vendor batch, shipment) so reviewers
 * work in context. Lightweight container: all facts live on the invoices and
 * their lines; batch metrics are DERIVED, never stored.
 */
class Batch extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'notes',
        'vendor_id',
        'status',
        'created_by',
        'archived_at',
    ];

    protected $attributes = [
        'status' => 'open',
    ];

    protected $casts = [
        'status'      => BatchStatus::class,
        'archived_at' => 'datetime',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Derive status from the invoices this batch holds.
     *
     * Returns `null` when the batch is empty or archived — those states stay
     * as they are (Open for empty, Archived for archived).
     *
     * @return BatchStatus|null
     */
    public function deriveStatus(): ?BatchStatus
    {
        if ($this->status === BatchStatus::Archived) {
            return null;
        }

        $statuses = $this->invoices()->pluck('status');

        if ($statuses->isEmpty()) {
            return BatchStatus::Open;
        }

        $terminal = [
            InvoiceStatus::Posted->value,
            InvoiceStatus::Rejected->value,
            InvoiceStatus::OnHold->value,
        ];

        $allTerminal = $statuses->every(fn ($s) => in_array(
            $s instanceof InvoiceStatus ? $s->value : (string) $s,
            $terminal,
            true,
        ));

        if ($allTerminal) {
            return BatchStatus::Closed;
        }

        $preReview = [
            InvoiceStatus::Uploaded->value,
            InvoiceStatus::Queued->value,
            InvoiceStatus::Extracting->value,
            InvoiceStatus::ExtractionFailed->value,
            InvoiceStatus::Matching->value,
            InvoiceStatus::DuplicateSuspect->value,
        ];

        $anyPreReview = $statuses->contains(fn ($s) => in_array(
            $s instanceof InvoiceStatus ? $s->value : (string) $s,
            $preReview,
            true,
        ));

        return $anyPreReview ? BatchStatus::Open : BatchStatus::UnderReview;
    }

    /**
     * Rolled-up metrics across the invoices this batch holds. Derived — never
     * cached on the batch row.
     *
     * @return array{
     *   invoice_count: int,
     *   flagged_count: int,
     *   approved_count: int,
     *   total_overcharge: int,
     *   total_amount: int,
     *   progress: float
     * }
     */
    public function metrics(): array
    {
        $invoiceIds = $this->invoices()->pluck('id');

        if ($invoiceIds->isEmpty()) {
            return [
                'invoice_count'    => 0,
                'flagged_count'    => 0,
                'approved_count'   => 0,
                'total_overcharge' => 0,
                'total_amount'     => 0,
                'progress'         => 0.0,
            ];
        }

        $lines = InvoiceLine::whereIn('invoice_id', $invoiceIds);

        $flagged = (clone $lines)
            ->whereIn('status', ['price_mismatch', 'no_contract', 'review_needed', 'not_found'])
            ->count();

        $approved = (clone $lines)->where('status', 'approved')->count();
        $total    = (clone $lines)->count();

        $overcharge = (int) Invoice::whereIn('id', $invoiceIds)
            ->where('total_variance', '>', 0)
            ->sum('total_variance');

        $totalAmount = (int) Invoice::whereIn('id', $invoiceIds)->sum('total_amount');

        return [
            'invoice_count'    => $invoiceIds->count(),
            'flagged_count'    => $flagged,
            'approved_count'   => $approved,
            'total_overcharge' => $overcharge,
            'total_amount'     => $totalAmount,
            'progress'         => $total === 0 ? 0.0 : round($approved / $total, 4),
        ];
    }
}
