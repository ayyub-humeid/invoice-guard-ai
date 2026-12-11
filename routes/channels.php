<?php

use App\Models\Invoice;
use Illuminate\Support\Facades\Broadcast;

/**
 * Register broadcast channel authorization callbacks.
 *
 * invoices.{invoiceId} — private channel for real-time invoice status updates.
 * The company scope limits this to the user's own (or viewed) company.
 */
Broadcast::channel('invoices.{invoiceId}', function ($user, $invoiceId) {
    return Invoice::whereKey($invoiceId)->exists();
});
