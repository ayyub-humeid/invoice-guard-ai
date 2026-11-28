<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * ApprovalService — Session 11
 *
 * Financial decisions on invoice lines: approve, hold, reject. One decision per
 * line, written through {@see InvoiceLine::transitionTo()} so every action
 * leaves an invoice_events row with the actor. The derived invoice status
 * (partially_approved / on_hold / posted / needs_review) is written by
 * {@see \App\Observers\InvoiceLineObserver}, never here.
 *
 * NO stock side-effects. That belongs to receiving ({@see ReceivingService}).
 * A line that was already approved or rejected is a no-op on a second call.
 */
class ApprovalService
{
    /** Statuses from which a line can be approved. */
    private const APPROVABLE = [
        LineStatus::Matched,
        LineStatus::PriceMismatch,
        LineStatus::NoContract,
        LineStatus::Held,
    ];

    /** Statuses that must be resolved before a decision can be made. */
    private const UNRESOLVED = [
        LineStatus::Pending,
        LineStatus::ReviewNeeded,
        LineStatus::NotFound,
        LineStatus::UomMismatch,
    ];

    public function approveLine(InvoiceLine $line, User $actor, ?string $reason = null): InvoiceLine
    {
        if ($line->status === LineStatus::Approved) {
            return $line;  // idempotent
        }

        $this->guardResolved($line);

        if (! in_array($line->status, self::APPROVABLE, true)) {
            throw new DomainException(
                "Line #{$line->id} cannot be approved from status {$line->status->value}."
            );
        }

        // Exceptions require a reason: Dr. Qasem's audit requirement.
        if (in_array($line->status, [LineStatus::PriceMismatch, LineStatus::NoContract], true)
            && blank($reason)
        ) {
            throw new DomainException(
                "Approving a {$line->status->value} line requires a reason."
            );
        }

        return $line->transitionTo(
            LineStatus::Approved,
            actorId: $actor->id,
            metadata: array_filter(['reason' => $reason, 'variance' => (int) $line->variance_amount]),
        );
    }

    public function holdLine(InvoiceLine $line, User $actor, string $reason): InvoiceLine
    {
        if ($line->status === LineStatus::Held) {
            return $line;
        }

        if (blank($reason)) {
            throw new DomainException('A hold requires a reason.');
        }

        if ($line->status->isDecided()) {
            throw new DomainException(
                "Line #{$line->id} is already {$line->status->value}; a decided line cannot be held."
            );
        }

        return $line->transitionTo(
            LineStatus::Held,
            actorId: $actor->id,
            metadata: ['reason' => $reason],
        );
    }

    public function rejectLine(InvoiceLine $line, User $actor, string $reason): InvoiceLine
    {
        if ($line->status === LineStatus::Rejected) {
            return $line;
        }

        if (blank($reason)) {
            throw new DomainException('A rejection requires a reason.');
        }

        if ($line->status === LineStatus::Approved) {
            throw new DomainException("Line #{$line->id} is already approved.");
        }

        return $line->transitionTo(
            LineStatus::Rejected,
            actorId: $actor->id,
            metadata: ['reason' => $reason],
        );
    }

    /**
     * Approve every matched line on the invoice in one transaction.
     *
     * Only the "all green" lines are touched — price_mismatch, no_contract,
     * review_needed etc. need an individual decision with a reason. Returns the
     * number of lines actually approved.
     */
    public function approveAllMatched(Invoice $invoice, User $actor): int
    {
        return DB::transaction(function () use ($invoice, $actor): int {
            $count = 0;

            foreach ($invoice->lines()->where('status', LineStatus::Matched->value)->get() as $line) {
                $line->setRelation('invoice', $invoice);
                $this->approveLine($line, $actor);
                $count++;
            }

            return $count;
        });
    }

    private function guardResolved(InvoiceLine $line): void
    {
        if (in_array($line->status, self::UNRESOLVED, true)) {
            throw new DomainException(
                "Line #{$line->id} is {$line->status->value} — resolve the item/UOM before approving."
            );
        }
    }
}
