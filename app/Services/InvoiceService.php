<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Helpers\FileHelper;
use App\Jobs\ProcessInvoiceJob;
use App\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    /**
     * Upload multiple invoice files.
     *
     * For each file: validate → store → hash → check duplicate → create record → dispatch job.
     * Per CLAUDE.md rule 6: AI never runs in the HTTP request — dispatches queued job.
     * Per CLAUDE.md rule 9: all business logic lives here, not in the controller.
     *
     * @param  array<UploadedFile>  $files
     * @return Collection<int, Invoice>
     */
    public function upload(array $files): Collection
    {
        $invoices = collect();

        foreach ($files as $file) {
            $invoice = DB::transaction(function () use ($file) {
                // Store file using the default disk (FileHelper — no explicit disk).
                $stored = FileHelper::storeUpload($file, 'invoices');

                // Check for duplicate hash.
                $existingInvoice = Invoice::where('file_hash', $stored['hash'])->first();

                $invoice = Invoice::create([
                    'invoice_number'    => null,  // populated by AI extraction
                    'invoice_date'      => null,  // populated by AI extraction
                    'total_amount'      => 0,     // populated by AI extraction
                    'file_path'         => $stored['path'],
                    'file_hash'         => $stored['hash'],
                    'original_filename' => $stored['original_name'],
                    'duplicate_of'      => $existingInvoice?->id,
                    'status'            => $existingInvoice
                        ? InvoiceStatus::DuplicateSuspect
                        : InvoiceStatus::Uploaded,
                ]);

                // Log the initial event — CLAUDE.md rule 7.
                $invoice->events()->create([
                    'actor_id'    => auth()->id(),
                    'event_type'  => $existingInvoice ? 'duplicate_detected' : 'uploaded',
                    'from_status' => null,
                    'to_status'   => $invoice->status->value,
                    'metadata'    => $existingInvoice
                        ? ['duplicate_of' => $existingInvoice->id]
                        : null,
                    'created_at'  => now(),
                ]);

                // Only dispatch processing job for non-duplicate invoices.
                if (!$existingInvoice) {
                    ProcessInvoiceJob::dispatch($invoice);
                }

                return $invoice;
            });

            $invoices->push($invoice);
        }

        return $invoices;
    }

    /**
     * Paginated list of invoices with optional search and status filter.
     */
    public function list(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return Invoice::query()
            ->with('vendor')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('original_filename', 'ILIKE', "%{$search}%")
                      ->orWhere('invoice_number', 'ILIKE', "%{$search}%")
                      ->orWhereHas('vendor', fn ($v) => $v->where('name', 'ILIKE', "%{$search}%"));
                });
            })
            ->when($status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Retry extraction for a failed invoice.
     * Transitions extraction_failed → queued and re-dispatches the job.
     */
    public function retryExtraction(Invoice $invoice): void
    {
        // Prevent retrying if the invoice is not in a failed state
        if ($invoice->status !== InvoiceStatus::ExtractionFailed && $invoice->status !== InvoiceStatus::Uploaded) {
            abort(400, "Cannot retry an invoice in status: {$invoice->status->value}");
        }

        $invoice->transitionTo(
            InvoiceStatus::Queued,
            actorId: auth()->id(),
            metadata: ['reason' => 'manual_retry'],
        );

        ProcessInvoiceJob::dispatch($invoice);
    }
}
