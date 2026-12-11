<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin       = 'admin';
    case Finance     = 'finance';
    case Procurement = 'procurement';
    case Warehouse   = 'warehouse';

    /** Can approve / hold / reject invoice lines (financial decisions). */
    public function canApprove(): bool
    {
        return in_array($this, [self::Admin, self::Finance, self::Procurement], true);
    }

    /** Can record physical receipts (receiving). */
    public function canReceive(): bool
    {
        return in_array($this, [self::Admin, self::Warehouse], true);
    }

    /** Can confirm a vendor-item match in the Review Center. */
    public function canConfirmMatch(): bool
    {
        return in_array($this, [self::Admin, self::Procurement], true);
    }

    /** Can add, change or delete vendors, items and contracts. */
    public function canManageCatalog(): bool
    {
        return in_array($this, [self::Admin, self::Procurement], true);
    }

    /** Can remove an invoice that has not posted to stock. Admin or Finance only. */
    public function canDeleteInvoices(): bool
    {
        return in_array($this, [self::Admin, self::Finance], true);
    }
}
