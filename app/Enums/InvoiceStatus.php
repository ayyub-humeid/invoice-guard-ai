<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Matched    = 'matched';
    case Mismatched = 'mismatched';
    case Approved   = 'approved';
    case Rejected   = 'rejected';
    case Duplicate  = 'duplicate';

    public function label(): string
    {
        return match ($this) {
            self::Pending    => 'Pending',
            self::Processing => 'Processing',
            self::Matched    => 'Matched',
            self::Mismatched => 'Mismatched',
            self::Approved   => 'Approved',
            self::Rejected   => 'Rejected',
            self::Duplicate  => 'Duplicate',
        };
    }

    /** Terminal statuses accept no further transitions. */
    public function isTerminal(): bool
    {
        return in_array($this, [self::Approved, self::Rejected, self::Duplicate]);
    }
}
