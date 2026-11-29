<?php

namespace App\Enums;

/**
 * Session 14 — Batch lifecycle.
 *
 * Derived from the invoices it contains (see Batch::deriveStatus()), except
 * Archived which is a manual action by the batch creator or an Admin.
 */
enum BatchStatus: string
{
    /** At least one invoice still processing/needing review. */
    case Open = 'open';

    /** All invoices extracted; at least one still awaits a human decision. */
    case UnderReview = 'under_review';

    /** Every invoice has been posted, approved, rejected, or held. */
    case Closed = 'closed';

    /** Manually archived — no longer in active rotation. */
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Open        => 'Open',
            self::UnderReview => 'Under Review',
            self::Closed      => 'Closed',
            self::Archived    => 'Archived',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Archived;
    }
}
