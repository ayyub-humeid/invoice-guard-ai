<?php

namespace App\Observers;

use App\Models\InvoiceLine;

/**
 * The only trigger for line-derived invoice statuses (CLAUDE.md rule 3).
 *
 * Query-builder mass updates bypass model events, so lines must be written
 * through the model.
 */
class InvoiceLineObserver
{
    public function saved(InvoiceLine $line): void
    {
        $line->invoice?->syncStatusFromLines();
    }

    public function deleted(InvoiceLine $line): void
    {
        $line->invoice?->syncStatusFromLines();
    }
}
