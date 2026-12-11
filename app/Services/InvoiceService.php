<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Helpers\FileHelper;
use App\Jobs\ProcessInvoiceJob;
use App\Models\Invoice;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    public const OVERCHARGED = 'overcharged';

    /**
     * Upload multiple invoice files, optionally into a batch.
     *
     * For each file: validate → store → hash → check duplicate → create record → dispatch job.
     * Per CLAUDE.md rule 6: AI never runs in the HTTP request — dispatches queued job.
     * Per CLAUDE.md rule 9: all business logic lives here, not in the controller.
     *
     * @param  array<UploadedFile>  $files
     * @param  int|null  $batchId  Session 14: optional batch to attach every uploaded invoice to.
     * @return Collection<int, Invoice>
     */
    public function upload(array $files, ?int $batchId = null): Collection
    {
        $invoices = collect();

        foreach ($files as $file) {
            $invoice = DB::transaction(function () use ($file, $batchId) {
                // Store file using the default disk (FileHelper — no explicit disk).
                $stored = FileHelper::storeUpload($file, 'invoices');

                // Check for duplicate hash.
                $existingInvoice = Invoice::where('file_hash', $stored['hash'])->first();

                $invoice = Invoice::create([
                    'batch_id'          => $batchId,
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
     * Paginated invoices for the workspace.
     *
     * @param  int|string|null  $batch  batch id, 'none' for unassigned, null for all
     * @param  string|null  $view  work state key of InvoiceStatus::workViews(), null for all
     */
    public function list(
        ?string $search = null,
        int|string|null $batch = null,
        ?string $view = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $statuses = InvoiceStatus::workViews()[$view] ?? null;

        return $this->filtered($search, $batch)
            ->with(['vendor:id,name', 'batch:id,name'])
            ->withCount(['lines as flagged_lines_count' => fn ($q) => $q->whereIn(
                'status',
                collect(LineStatus::cases())->filter->isException()->map->value->all(),
            )])
            ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
            ->when($view === self::OVERCHARGED, fn ($q) => $this->onlyOvercharged($q))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Number of invoices behind each work-state tab, for the same search and batch.
     *
     * @return array<string,int>
     */
    public function viewCounts(?string $search = null, int|string|null $batch = null): array
    {
        $byStatus = $this->filtered($search, $batch)
            ->toBase()
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['all' => (int) $byStatus->sum()];

        foreach (InvoiceStatus::workViews() as $view => $statuses) {
            $counts[$view] = (int) $byStatus->only($statuses)->sum();
        }

        $counts[self::OVERCHARGED] = $this->onlyOvercharged($this->filtered($search, $batch))->count();

        return $counts;
    }

    /** A view by money rather than by status: it spans open and posted invoices. */
    private function onlyOvercharged(Builder $query): Builder
    {
        return $query->whereHas('lines', fn ($lines) => $lines->overcharged());
    }

    /** @return array{all:int, unassigned:int} */
    public function batchTotals(): array
    {
        return [
            'all'        => Invoice::count(),
            'unassigned' => Invoice::whereNull('batch_id')->count(),
        ];
    }

    private function filtered(?string $search, int|string|null $batch): Builder
    {
        return Invoice::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('original_filename', 'ILIKE', "%{$search}%")
                      ->orWhere('invoice_number', 'ILIKE', "%{$search}%")
                      ->orWhereHas('vendor', fn ($v) => $v->where('name', 'ILIKE', "%{$search}%"));
                });
            })
            ->when($batch === 'none', fn ($q) => $q->whereNull('batch_id'))
            ->when(is_int($batch), fn ($q) => $q->where('batch_id', $batch));
    }

    /**
     * Retry extraction for a failed invoice.
     * Transitions extraction_failed → queued and re-dispatches the job.
     */
    public function retryExtraction(Invoice $invoice): void
    {
        // Prevent retrying if the invoice is not in a failed state
        if ($invoice->status !== InvoiceStatus::ExtractionFailed && $invoice->status !== InvoiceStatus::Uploaded) {
            abort(400, __('app.errors.cannot_retry', [
                'status' => __("app.invoices.status_labels.{$invoice->status->value}"),
            ]));
        }

        $invoice->transitionTo(
            InvoiceStatus::Queued,
            actorId: auth()->id(),
            metadata: ['reason' => 'manual_retry'],
        );

        ProcessInvoiceJob::dispatch($invoice);
    }

    /**
     * Flag a rescan of an invoice we already have.
     *
     * Upload only catches byte-identical files (same hash). A rescan or a photo of
     * the same paper invoice has different bytes, so after extraction we compare
     * vendor + invoice number against earlier invoices. Only the later invoice is
     * flagged, so two copies processed together never flag each other.
     *
     * @return bool true when the invoice was marked duplicate_suspect
     */
    public function flagDuplicateByNumber(Invoice $invoice): bool
    {
        if ($invoice->vendor_id === null
            || $invoice->invoice_number === null
            || $invoice->status !== InvoiceStatus::Extracted) {
            return false;
        }

        $original = Invoice::query()
            ->where('vendor_id', $invoice->vendor_id)
            ->where('invoice_number', $invoice->invoice_number)
            ->where('id', '<', $invoice->id)
            ->orderBy('id')
            ->first(['id']);

        if ($original === null) {
            return false;
        }

        DB::transaction(function () use ($invoice, $original): void {
            $invoice->update(['duplicate_of' => $original->id]);
            $invoice->transitionTo(
                InvoiceStatus::DuplicateSuspect,
                metadata: ['duplicate_of' => $original->id, 'matched_by' => 'vendor_and_invoice_number'],
                eventType: 'duplicate_detected',
            );
        });

        return true;
    }

    /**
     * Delete an invoice and its file.
     *
     * Blocked after any goods have been received: the stock ledger is append-only
     * (CLAUDE.md rule 1), so an invoice that produced stock_movements must stay.
     * Reject the lines instead.
     *
     * The invoice rows (events, lines) cascade with the parent; the file on disk
     * is removed inside the same transaction. A forensic record of who deleted
     * what is written to the invoices log channel before the DB rows vanish.
     *
     * @throws DomainException when goods have been received against this invoice
     */
    public function delete(Invoice $invoice, User $actor): void
    {
        if ($invoice->goodsReceived()->exists()) {
            throw new DomainException(__('app.errors.invoice_posted_to_stock'));
        }

        DB::transaction(function () use ($invoice, $actor): void {
            Log::channel('invoices')->info('invoice.deleted', [
                'invoice_id'        => $invoice->id,
                'actor_id'          => $actor->id,
                'original_filename' => $invoice->original_filename,
                'vendor_id'         => $invoice->vendor_id,
                'total_amount'      => $invoice->total_amount,
                'status'            => $invoice->status->value,
            ]);

            $filePath = $invoice->file_path;

            // cascades invoice_lines, invoice_events via FK
            $invoice->delete();

            if ($filePath && Storage::exists($filePath)) {
                Storage::delete($filePath);
            }
        });
    }
}
