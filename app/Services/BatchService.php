<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Invoice;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BatchService — Session 14
 *
 * All batch business logic (CLAUDE.md rule 9). Batch status is DERIVED from
 * the invoices it holds (see {@see Batch::deriveStatus()}); archiving is the
 * only manual transition.
 */
class BatchService
{
    public function list(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 20,
    ): LengthAwarePaginator {
        return Batch::query()
            ->with(['vendor', 'creator'])
            ->withCount('invoices')
            ->when($search, function ($q, $search) {
                $q->where(function ($qq) use ($search) {
                    $qq->where('name', 'ILIKE', "%{$search}%")
                        ->orWhere('description', 'ILIKE', "%{$search}%");
                });
            })
            ->when($status, fn($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Active batches for the invoices sidebar, newest first. The selected batch
     * is always included, even when the search or the limit would hide it.
     */
    public function sidebar(?string $search = null, ?int $selectedId = null, int $limit = 30): Collection
    {
        $query = fn () => Batch::query()
            ->select(['id', 'name', 'status'])
            ->withCount([
                'invoices',
                'invoices as action_count' => fn ($q) => $q->whereIn('status', InvoiceStatus::workViews()['action']),
            ]);

        $batches = $query()
            ->where('status', '!=', BatchStatus::Archived->value)
            ->when($search, fn ($q, $s) => $q->where('name', 'ILIKE', "%{$s}%"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($selectedId !== null && ! $batches->contains('id', $selectedId)) {
            $selected = $query()->find($selectedId);

            if ($selected !== null) {
                $batches->prepend($selected);
            }
        }

        return $batches;
    }

    /**
     * Move several invoices at once; all move or none do.
     *
     * @param  list<int>  $invoiceIds
     */
    public function moveInvoices(array $invoiceIds, ?Batch $target, User $actor): void
    {
        DB::transaction(function () use ($invoiceIds, $target, $actor): void {
            foreach (Invoice::whereIn('id', $invoiceIds)->lockForUpdate()->get() as $invoice) {
                $this->moveInvoice($invoice, $target, $actor);
            }
        });
    }

    public function create(array $data, User $actor): Batch
    {
        return Batch::create([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'vendor_id'   => $data['vendor_id'] ?? null,
            'status'      => BatchStatus::Open,
            'created_by'  => $actor->id,
        ]);
    }

    public function update(Batch $batch, array $data): Batch
    {
        $this->guardNotArchived($batch);

        $batch->update(array_intersect_key($data, array_flip([
            'name',
            'description',
            'notes',
            'vendor_id',
        ])));

        return $batch->refresh();
    }

    public function archive(Batch $batch, User $actor): Batch
    {
        $this->authorizeAdminOrCreator($batch, $actor);

        if ($batch->status === BatchStatus::Archived) {
            return $batch;  // idempotent
        }

        $batch->update([
            'status'      => BatchStatus::Archived,
            'archived_at' => now(),
        ]);

        return $batch->refresh();
    }

    public function delete(Batch $batch, User $actor): void
    {
        $this->authorizeAdminOrCreator($batch, $actor);

        // ON DELETE SET NULL on invoices.batch_id — invoices survive.
        $batch->delete();
    }

    /**
     * Move an invoice between batches. Pass `null` to detach.
     */
    public function moveInvoice(Invoice $invoice, ?Batch $target, User $actor): void
    {
        $from = $invoice->batch_id;
        $to   = $target?->id;

        if ($from === $to) {
            return;  // no-op
        }

        if ($target !== null) {
            $this->guardNotArchived($target);
        }

        DB::transaction(function () use ($invoice, $target, $actor, $from, $to): void {
            $invoice->update(['batch_id' => $to]);

            $invoice->events()->create([
                'actor_id'    => $actor->id,
                'event_type'  => 'batch_moved',
                'from_status' => $invoice->status->value,
                'to_status'   => $invoice->status->value,
                'metadata'    => [
                    'from_batch_id' => $from,
                    'to_batch_id'   => $to,
                ],
                'created_at'  => now(),
            ]);

            $this->syncStatus(Batch::find($from));
            $this->syncStatus($target?->fresh());
        });
    }

    /**
     * Recompute and persist a batch's derived status. Safe to call at any
     * point — on empty batches, archived batches, or after a line/invoice
     * state change.
     */
    // this fun syncStatus method
    // is used to update the status
    // of a batch based on the status of its invoices.
    //  It checks if the batch is null, derives the
    // new status using the deriveStatus method,
    // and updates the batch's status if it has changed.
    //  This ensures that the batch's status accurately
    // reflects the state of its invoices.
    public function syncStatus(?Batch $batch): void
    {
        if ($batch === null) {
            return;
        }

        $derived = $batch->deriveStatus();

        if ($derived !== null && $derived !== $batch->status) {
            $batch->update(['status' => $derived]);
        }
    }

    private function guardNotArchived(Batch $batch): void
    {
        if ($batch->status === BatchStatus::Archived) {
            throw new DomainException("Batch #{$batch->id} is archived and cannot be modified.");
        }
    }

    private function authorizeAdminOrCreator(Batch $batch, User $actor): void
    {
        $isAdmin   = $actor->role === UserRole::Admin;
        $isCreator = (int) $batch->created_by === (int) $actor->id;

        if (! $isAdmin && ! $isCreator) {
            throw new DomainException(
                "Only an Admin or the batch creator can perform this action."
            );
        }
    }
}
