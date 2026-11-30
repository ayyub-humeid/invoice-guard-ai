<?php

namespace App\Jobs;

use App\Enums\InvoiceStatus;
use App\Jobs\ItemMatchingJob;
use App\Models\Invoice;
use App\Services\InvoiceExtractionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ProcessInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     * 2 tries total = 1 initial + 1 retry (per task spec: "Retry up to 2 times").
     */
    public int $tries = 2;

    /**
     * The number of seconds the job can run before timing out.
     * Vision API calls can take up to 60 seconds for large invoices.
     */
    public int $timeout = 120;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
        $this->onQueue('invoices');
    }

    /**
     * Execute the job.
     *
     * Full 3-step extraction pipeline (Session 6):
     *   uploaded → queued → extracting → extracted (or extraction_failed)
     *
     * Per CLAUDE.md rules:
     *   Rule 6: AI extraction NEVER runs in the HTTP request — always a queued job.
     *   Rule 7: Every state transition writes to invoice_events.
     *
     * Each transition broadcasts InvoiceStatusChanged via Reverb so the frontend
     * updates the status card in real-time (no polling, no page refresh).
     */
    public function handle(InvoiceExtractionService $extractionService): void
    {
        $invoice = $this->invoice->fresh();

        // The invoice may have been deleted between dispatch and handling.
        if ($invoice === null) {
            Log::channel('invoices')->info("ProcessInvoiceJob: Invoice #{$this->invoice->id} was deleted before the job ran, skipping.");

            return;
        }

        // Safety guard: skip if already past initial states (e.g. retry after partial run)
        if (! in_array($invoice->status, [InvoiceStatus::Uploaded, InvoiceStatus::Queued, InvoiceStatus::Extracting])) {
            Log::channel('invoices')->info("ProcessInvoiceJob: Invoice #{$invoice->id} already at {$invoice->status->value}, skipping.", [
                'invoice_id' => $invoice->id,
                'status'     => $invoice->status->value,
            ]);
            return;
        }

        // ── Transition: uploaded → queued ─────────────────────────────────────────
        // Broadcast lets frontend know the job has been picked up by a worker.
        if ($invoice->status === InvoiceStatus::Uploaded) {
            $invoice->transitionTo(InvoiceStatus::Queued);
            // Small delay ensures the frontend Echo listener is mounted before
            // the next transition arrives (avoids race condition on initial load).
            sleep(2);
        }

        // ── Transition: queued → extracting ───────────────────────────────────────
        // Broadcast: UI shows "Extracting..." spinner.
        if ($invoice->status === InvoiceStatus::Queued) {
            $invoice->transitionTo(InvoiceStatus::Extracting);
        }

        // ── AI Extraction (via InvoiceExtractionService) ──────────────────────────
        // Exceptions from invalid files (InvalidArgumentException) are caught here
        // and marked as permanent failures (no retry). All other exceptions bubble
        // up and trigger Laravel's built-in retry mechanism.

        try {
            $this->runExtraction($invoice, $extractionService);
        } catch (InvalidArgumentException $e) {
            // Permanent failure: file is missing or corrupted — don't retry.
            $this->markExtractionFailed($invoice, $e, retry: false);
            $this->fail($e);
        }
    }

    /**
     * Run the AI extraction and handle the success path.
     */
    private function runExtraction(Invoice $invoice, InvoiceExtractionService $extractionService): void
    {
        // The extraction service:
        //   - Reads file from storage
        //   - Calls Claude vision model via InvoiceExtractionAgent
        //   - Stores raw_ai_response (JSONB) on the invoice
        //   - Creates invoice_lines with status='pending'
        $extracted = $extractionService->extract($invoice);

        // ── On success: transition extracted → dispatch ItemMatchingJob ───────────
        $invoice->transitionTo(InvoiceStatus::Extracted);

        Log::channel('invoices')->info("ProcessInvoiceJob: Invoice #{$invoice->id} successfully extracted", [
            'invoice_id'  => $invoice->id,
            'lines_count' => count($extracted['invoice_lines'] ?? []),
        ]);

        // Hand off to Session 8 item matching (extracted -> matching -> …).
        ItemMatchingJob::dispatch($invoice)->onQueue('invoices');
    }

    /**
     * Mark the invoice as extraction_failed.
     *
     * @param  bool  $retry  Whether this failure should allow job retries
     */
    private function markExtractionFailed(Invoice $invoice, \Throwable $exception, bool $retry = true): void
    {
        Log::channel('invoices')->error("ProcessInvoiceJob: Extraction failed for Invoice #{$invoice->id}", [
            'invoice_id' => $invoice->id,
            'error'      => $exception->getMessage(),
            'trace'      => $exception->getTraceAsString(),
            'retry'      => $retry,
        ]);

        $fresh = $invoice->fresh();

        if ($fresh === null) {
            return;
        }

        if (in_array($fresh->status, [InvoiceStatus::Queued, InvoiceStatus::Extracting])) {
            try {
                $fresh->transitionTo(
                    InvoiceStatus::ExtractionFailed,
                    metadata: [
                        'error'    => $exception->getMessage(),
                        'retrying' => $retry && $this->attempts() < $this->tries,
                    ],
                );
            } catch (\Throwable $transitionError) {
                Log::channel('invoices')->error('Failed to transition invoice to extraction_failed', [
                    'invoice_id' => $invoice->id,
                    'error'      => $transitionError->getMessage(),
                ]);
            }
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     *
     * Transitions to extraction_failed so the UI shows a red badge + retry button.
     * Per task spec: "If all retries exhausted: stay extraction_failed"
     */
    public function failed(?\Throwable $exception): void
    {
        Log::channel('invoices')->error("ProcessInvoiceJob: All retries exhausted for Invoice #{$this->invoice->id}", [
            'invoice_id' => $this->invoice->id,
            'error'      => $exception?->getMessage(),
        ]);

        $invoice = $this->invoice->fresh();

        if ($invoice === null) {
            return; // deleted; nothing to transition
        }

        if (in_array($invoice->status, [InvoiceStatus::Queued, InvoiceStatus::Extracting])) {
            try {
                $invoice->transitionTo(
                    InvoiceStatus::ExtractionFailed,
                    metadata: ['error' => $exception?->getMessage()],
                );
            } catch (\Throwable $e) {
                Log::channel('invoices')->error('Failed to transition invoice to extraction_failed in failed()', [
                    'invoice_id' => $invoice->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        }
    }
}
