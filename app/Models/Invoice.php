<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Events\InvoiceStatusChanged;
use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'batch_id',
        'invoice_number',
        'invoice_date',
        'currency',
        'total_amount',     // integer minor units — CLAUDE.md convention
        'total_variance',   // integer minor units — positive = overcharge
        'file_path',
        'file_hash',
        'original_filename',
        'duplicate_of',
        'raw_ai_response',
    ];

    // 'status' is intentionally not fillable: writes go through transitionTo()
    // (manual stages) or InvoiceLineObserver -> syncStatusFromLines() (derived).
    protected $attributes = [
        'status' => 'uploaded',
    ];

    protected $casts = [
        'invoice_date'    => 'date:Y-m-d',
        'status'          => InvoiceStatus::class,
        'raw_ai_response' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvoiceEvent::class);
    }

    public function goodsReceived(): HasMany
    {
        return $this->hasMany(GoodsReceived::class);
    }

    /** The canonical invoice that this one is a duplicate of (self-referential). */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'duplicate_of');
    }

    /**
     * Move the invoice through pre-matching stages (upload, extraction, matching
     * start, duplicate handling). Line-derived statuses are refused here —
     * {@see InvoiceLineObserver} is their only writer (CLAUDE.md rule 3).
     *
     * @throws \InvalidArgumentException if the transition is not allowed
     */
    public function transitionTo(
        InvoiceStatus $to,
        ?int $actorId = null,
        ?array $metadata = null,
        string $eventType = 'status_transition',
    ): self {
        $from = $this->status;

        if ($to->isLineDerived() || ! $from->canTransitionTo($to)) {
            throw new \InvalidArgumentException(
                "Invalid status transition: {$from->value} → {$to->value}"
            );
        }

        DB::transaction(fn () => $this->writeStatus($to, $actorId, $metadata, $eventType));

        return $this;
    }

    /**
     * Derive the status from the lines and persist it when it changed.
     *
     * Called only by InvoiceLineObserver on InvoiceLine saved/deleted.
     * Takes a row lock so two line writes cannot race.
     */
    public function syncStatusFromLines(): void
    {
        DB::transaction(function (): void {
            $current = static::query()->lockForUpdate()->find($this->getKey());

            if ($current === null) {
                return;
            }

            $lineStatuses = $current->lines()->get()
                ->map(fn (InvoiceLine $line) => $line->status);

            $derived = InvoiceStatus::fromLineStatuses($lineStatuses, $current->status);

            if ($derived !== null && $derived !== $current->status) {
                $current->writeStatus(
                    $derived,
                    auth()->id(),
                    ['source' => 'line_statuses'],
                    'status_transition',
                );
            }

            $this->setAttribute('status', $current->status);
            $this->syncOriginalAttribute('status');
        });
    }

    /** Persist a status with its audit row (CLAUDE.md rule 7) and broadcast after commit. */
    public function writeStatus(InvoiceStatus $to, ?int $actorId, ?array $metadata, string $eventType): void
    {
        $from = $this->status;

        $this->forceFill(['status' => $to])->save();

        $this->events()->create([
            'actor_id'    => $actorId,
            'event_type'  => $eventType,
            'from_status' => $from->value,
            'to_status'   => $to->value,
            'metadata'    => $metadata,
            'created_at'  => now(),
        ]);

        DB::afterCommit(function (): void {
            broadcast(new InvoiceStatusChanged($this));
        });
    }
}
