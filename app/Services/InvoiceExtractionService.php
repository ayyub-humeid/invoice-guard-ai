<?php

namespace App\Services;

use App\Helpers\TextHelper;
use App\AI\Agents\InvoiceExtractionAgent;
use App\Enums\LineStatus;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Files\StoredDocument;
use Laravel\Ai\Files\StoredImage;
use RuntimeException;

/**
 * InvoiceExtractionService
 *
 * Orchestrates AI-powered invoice data extraction.
 *
 * 3-Step flow (Session 6):
 *   Step 1 - Read the invoice file from the default disk (Storage::get)
 *   Step 2 - Send image/PDF directly to Claude vision model (no Tesseract OCR)
 *             via InvoiceExtractionAgent using StoredImage or StoredDocument attachment.
 *             Structured output is enforced by EXTRACTION_SCHEMA.json schema definition.
 *   Step 3 - Persist raw AI response to invoices.raw_ai_response (JSONB)
 *             and create invoice_lines with status='pending' (ready for Session 8 matching)
 *
 * Item matching (CLOSED loop) happens in Session 8 via ItemMatchingJob.
 *
 * Per CLAUDE.md:
 *   - Rule 6:  AI extraction NEVER runs in the HTTP request - always a queued job
 *   - Rule 9:  Business logic lives in app/Services
 *   - Money convention: all prices stored as INTEGER MINOR UNITS
 */
class InvoiceExtractionService
{
    /**
     * Extract structured data from an invoice image using the AI vision model.
     *
     * @param  Invoice  $invoice  The invoice record to extract data from
     * @return array<string, mixed>  The extracted data array (also persisted to DB)
     *
     * @throws \InvalidArgumentException  If the file cannot be read (permanent failure - no retry)
     * @throws RuntimeException           If the AI returns invalid data (temporary - retry allowed)
     */
    public function extract(Invoice $invoice): array
    {
        $invoiceId = $invoice->id;
        $filePath  = $invoice->file_path;

        // ── Step 1: Verify invoice file exists ────────────────────────────────────
        // Throws InvalidArgumentException for permanent failures (missing/empty file).
        // ProcessInvoiceJob catches this separately and does NOT retry.
        if (! Storage::exists($filePath)) {
            throw new \InvalidArgumentException(
                "Invoice file not found at storage path: {$filePath} (invoice #{$invoiceId})"
            );
        }

        // ── Step 2: Send image to Claude vision model ──────────────────────────────
        // Use the appropriate Laravel AI SDK file attachment type.
        // StoredImage / StoredDocument handles base64 encoding internally.
        $attachment = $this->buildAttachment($filePath);
        $agent      = InvoiceExtractionAgent::make();

        /** @var \Laravel\Ai\Responses\StructuredAgentResponse $response */
        $response = $agent->prompt(
            prompt: 'Extract all invoice data from the attached document. Follow your system instructions exactly.',
            attachments: [$attachment],
        );

        // The SDK enforces the schema, so toArray() returns the structured data
        $extracted = $response->toArray();

        if (empty($extracted) || ! isset($extracted['invoice_lines'])) {
            throw new RuntimeException(
                "AI returned invalid/empty structured response for invoice #{$invoiceId}. " .
                "Raw response: " . substr((string) $response, 0, 500)
            );
        }

        // ── Step 3: Persist raw response + create invoice_lines ───────────────────

        // 3a) Store full raw AI response for audit + debugging
        $invoice->update([
            'raw_ai_response' => $extracted,
            // Update header fields AI extracted from the invoice image
            'invoice_number'  => TextHelper::identifier($extracted['invoice_number'] ?? null) ?? $invoice->invoice_number,
            'invoice_date'    => $this->parseDate($extracted['invoice_date'] ?? null),
            'currency'        => $extracted['currency'] ?? 'ILS',
        ]);

        // 3b) Create invoice_lines from extracted data
        //     status='pending' — ready for Session 8 ItemMatchingJob
        $totalAmount = 0;

        foreach ($extracted['invoice_lines'] as $lineData) {
            // Prices already in minor units per agent instructions
            $billedPrice = (int) round($lineData['unit_price'] ?? 0);
            $lineTotal   = (int) round($lineData['line_total'] ?? 0);
            $quantity    = (float) ($lineData['quantity']      ?? 1);
            $confidence  = (float) ($lineData['confidence']    ?? 0.5);

            $invoice->lines()->create([
                'raw_item_text' => $lineData['raw_item_text']   ?? '',
                'quantity'      => $quantity,
                'uom'           => $lineData['unit_of_measure'] ?? 'unit',
                'billed_price'  => $billedPrice,
                'line_total'    => $lineTotal,
                'confidence'    => min(1.0, max(0.0, $confidence)),
                'status'        => LineStatus::Pending,
                // item_id null until Session 8 item matching resolves it
                'item_id'       => null,
            ]);

            $totalAmount += $lineTotal;
        }

        // 3c) Update invoice total_amount derived from extracted lines
        $invoice->update(['total_amount' => $totalAmount]);

        Log::channel('invoices')->info("Invoice #{$invoiceId} extracted successfully", [
            'invoice_id'   => $invoiceId,
            'vendor_name'  => $extracted['vendor_name']  ?? 'unknown',
            'lines_count'  => count($extracted['invoice_lines']),
            'total_amount' => $totalAmount,
            'currency'     => $extracted['currency'] ?? 'unknown',
        ]);

        return $extracted;
    }

    /**
     * Build the appropriate Laravel AI SDK file attachment for the given storage path.
     *
     * Images (jpg, jpeg, png, gif, webp) -> StoredImage (Anthropic vision)
     * PDFs and other documents           -> StoredDocument (Anthropic document beta)
     */
    private function buildAttachment(string $filePath): StoredImage|StoredDocument
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($extension, $imageExts, true)) {
            return new StoredImage($filePath);
        }

        // PDF and any other format sent as a document (Anthropic supports PDF natively)
        return new StoredDocument($filePath);
    }

    /**
     * Safely parse a date string from the AI response.
     * Returns null if unparseable (invoice_date is nullable per schema).
     * The sentinel "1970-01-01" returned by the agent signals "unreadable date".
     */
    private function parseDate(?string $dateStr): ?string
    {
        if (empty($dateStr) || $dateStr === '1970-01-01') {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($dateStr)->toDateString();
        } catch (\Exception) {
            return null;
        }
    }
}