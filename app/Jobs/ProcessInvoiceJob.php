<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 2;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 60;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    /**
     * Execute the job.
     *
     * For now: transitions uploaded → queued → extracting as a placeholder.
     * Session 6 will add actual AI extraction logic here.
     *
     * Per CLAUDE.md rule 6: AI extraction NEVER runs in the HTTP request.
     * Each transition broadcasts InvoiceStatusChanged via Reverb (handled by Invoice::transitionTo).
     */
    public function handle(): void
    {
        $invoice = $this->invoice->fresh();

        // Safety: skip if already past 'uploaded' status (e.g. retry scenarios).
        if (!in_array($invoice->status, [InvoiceStatus::Uploaded, InvoiceStatus::Queued])) {
            Log::info("ProcessInvoiceJob: Invoice #{$invoice->id} already at {$invoice->status->value}, skipping.");
            return;
        }

        // Transition: uploaded → queued
        if ($invoice->status === InvoiceStatus::Uploaded) {
            $invoice->transitionTo(InvoiceStatus::Queued);
            // Artificial delay to guarantee the frontend has time to mount and subscribe
            // to the WebSocket channel before the job finishes.
            sleep(4);
        }

        // Transition: queued → extracting
        $invoice->transitionTo(InvoiceStatus::Extracting);

        // ── Placeholder for Session 6 AI extraction logic ──
        // In the future, this is where the Vision model will:
        // 1. Read the invoice file
        // 2. Extract structured data (vendor, lines, totals)
        // 3. Transition to 'extracted' or 'extraction_failed'
        // 4. Populate invoice fields + create invoice_lines
        //
        // For now, we just leave it at 'extracting'.
        // The next session will add: $invoice->transitionTo(InvoiceStatus::Extracted);
    }

    /**
     * Handle a job failure.
     * Transitions to extraction_failed so the UI can show a retry button.
     */
    public function failed(?\Throwable $exception): void
    {
        Log::error("ProcessInvoiceJob failed for Invoice #{$this->invoice->id}", [
            'error' => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        // Only transition if we're in a state that allows it.
        if (in_array($invoice->status, [InvoiceStatus::Queued, InvoiceStatus::Extracting])) {
            try {
                $invoice->transitionTo(
                    InvoiceStatus::ExtractionFailed,
                    metadata: ['error' => $exception?->getMessage()],
                );
            } catch (\Throwable $e) {
                Log::error("Failed to transition invoice to extraction_failed", [
                    'invoice_id' => $invoice->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }
    }
}
