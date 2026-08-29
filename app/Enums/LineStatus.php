<?php

namespace App\Enums;

enum LineStatus: string
{
    case Pending       = 'pending';
    case Matched       = 'matched';
    case PriceMismatch = 'price_mismatch';
    case UomMismatch   = 'uom_mismatch';
    case NotFound      = 'not_found';
    case NoContract    = 'no_contract';
    case Approved      = 'approved';
    case Disputed      = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Pending       => 'Pending',
            self::Matched       => 'Matched',
            self::PriceMismatch => 'Price Mismatch',
            self::UomMismatch   => 'UOM Mismatch',
            self::NotFound      => 'Not Found',
            self::NoContract    => 'No Contract',
            self::Approved      => 'Approved',
            self::Disputed      => 'Disputed',
        };
    }

    /**
     * Whether this line is a mismatch — used to derive invoice status.
     * Per CLAUDE.md rule 3: never reject a whole invoice for one bad line.
     *
     * `no_contract` counts as a mismatch: the item was identified but no agreed
     * price exists on the invoice date, so a human must confirm the charge.
     */
    public function isMismatch(): bool
    {
        return in_array($this, [
            self::PriceMismatch,
            self::UomMismatch,
            self::NotFound,
            self::NoContract,
        ]);
    }
}
