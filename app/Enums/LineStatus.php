<?php

namespace App\Enums;

enum LineStatus: string
{
    case Pending       = 'pending';
    case Matched       = 'matched';
    case ReviewNeeded  = 'review_needed';
    case PriceMismatch = 'price_mismatch';
    case NoContract    = 'no_contract';
    case UomMismatch   = 'uom_mismatch';
    case NotFound      = 'not_found';
    case Approved      = 'approved';
    case Rejected      = 'rejected';
    case Held          = 'held';
    case Disputed      = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Pending       => 'Pending',
            self::Matched       => 'Matched',
            self::ReviewNeeded  => 'Review Needed',
            self::PriceMismatch => 'Price Mismatch',
            self::NoContract    => 'No Contract',
            self::UomMismatch   => 'UOM Mismatch',
            self::NotFound      => 'Not Found',
            self::Approved      => 'Approved',
            self::Rejected      => 'Rejected',
            self::Held          => 'On Hold',
            self::Disputed      => 'Disputed',
        };
    }

    /** An unresolved problem that needs a human before the line can be decided. */
    public function isException(): bool
    {
        return in_array($this, [
            self::ReviewNeeded,
            self::PriceMismatch,
            self::NoContract,
            self::UomMismatch,
            self::NotFound,
        ], true);
    }

    /** The item or unit is not resolved yet, so the line cannot be approved. */
    public function isUnresolved(): bool
    {
        return in_array($this, [self::Pending, self::ReviewNeeded, self::NotFound, self::UomMismatch], true);
    }

    /** Parked by a human: neither decided nor an open exception. */
    public function isHeld(): bool
    {
        return in_array($this, [self::Held, self::Disputed], true);
    }

    /** A final human decision. */
    public function isDecided(): bool
    {
        return in_array($this, [self::Approved, self::Rejected], true);
    }

    /** invoice_events.event_type recorded when a line enters this status. */
    public function eventType(): string
    {
        return match ($this) {
            self::Pending       => 'line_pending',
            self::Matched       => 'line_matched',
            self::ReviewNeeded  => 'line_review_needed',
            self::PriceMismatch => 'price_mismatch',
            self::NoContract    => 'line_no_contract',
            self::UomMismatch   => 'line_uom_ambiguous',
            self::NotFound      => 'line_not_found',
            self::Approved      => 'line_approved',
            self::Rejected      => 'line_rejected',
            self::Held          => 'line_held',
            self::Disputed      => 'line_disputed',
        };
    }
}
