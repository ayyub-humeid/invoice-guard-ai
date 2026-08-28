<?php

use Illuminate\Support\Facades\Broadcast;

/**
 * Register broadcast channel authorization callbacks.
 *
 * invoices.{invoiceId} — private channel for real-time invoice status updates.
 * MVP: any authenticated user is authorized (single admin user per CLAUDE.md).
 */
Broadcast::channel('invoices.{invoiceId}', function ($user, $invoiceId) {
    return (bool) $user;
});
