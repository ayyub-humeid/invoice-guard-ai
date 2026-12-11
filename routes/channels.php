<?php

use App\Models\Invoice;
use App\Tenancy\CompanyContext;
use Illuminate\Support\Facades\Broadcast;

/**
 * Register broadcast channel authorization callbacks.
 *
 * invoices.{invoiceId} — private channel for real-time invoice status updates.
 * Only users of the company that owns the invoice may subscribe.
 */
Broadcast::channel('invoices.{invoiceId}', function ($user, $invoiceId) {
    return $user->company_id !== null && CompanyContext::runFor($user->company_id, fn () => Invoice::whereKey($invoiceId)->exists());
});
