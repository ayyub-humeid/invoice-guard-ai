<?php

namespace App\Enums;

enum LineStatus: string
{
    case Pending       = 'pending';
    case Matched       = 'matched';
    case ReviewNeeded  = 'review_needed';
    case PriceMismatch = 'price_mismatch';
    case UomMismatch   = 'uom_mismatch';
    case NotFound      = 'not_found';
    case Approved      = 'approved';
    case Disputed      = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Pending       => 'Pending',
            self::Matched       => 'Matched',
            self::ReviewNeeded  => 'Review Needed',
            self::PriceMismatch => 'Price Mismatch',
            self::UomMismatch   => 'UOM Mismatch',
            self::NotFound      => 'Not Found',
            self::Approved      => 'Approved',
            self::Disputed      => 'Disputed',
        };
    }

    /**
     * Whether this line needs a human before the invoice can proceed — used to
     * derive invoice status. Per CLAUDE.md rule 3: never reject a whole invoice
     * for one bad line.
     */
    public function isMismatch(): bool
    {
        return in_array($this, [self::ReviewNeeded, self::PriceMismatch, self::UomMismatch, self::NotFound]);
    }
}
