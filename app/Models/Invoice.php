<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Events\InvoiceStatusChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'invoice_number',
        'invoice_date',
        'currency',
        'total_amount',     // integer minor units — CLAUDE.md convention
        'total_variance',   // integer minor units — negative = net overcharge
        'file_path',
        'file_hash',
        'original_filename',
        'duplicate_of',
        'status',
        'raw_ai_response',
    ];

    protected $casts = [
        'invoice_date'    => 'date',
        'status'          => InvoiceStatus::class,
        'raw_ai_response' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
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
     * Transition the invoice to a new status.
     *
     * Per CLAUDE.md rule 7: every state transition MUST write to invoice_events.
     * Validates the transition is allowed via InvoiceStatus::canTransitionTo().
     *
     * @throws \InvalidArgumentException if the transition is not allowed
     */
    public function transitionTo(
        InvoiceStatus $to,
        ?int $actorId = null,
        ?array $metadata = null,
    ): self {
        $from = $this->status;

        if (!$from->canTransitionTo($to)) {
            throw new \InvalidArgumentException(
                "Invalid status transition: {$from->value} → {$to->value}"
            );
        }

        $this->update(['status' => $to]);

        // Append-only audit log — CLAUDE.md rule 7.
        $this->events()->create([
            'actor_id'    => $actorId,
            'event_type'  => "status_transition",
            'from_status' => $from->value,
            'to_status'   => $to->value,
            'metadata'    => $metadata,
            'created_at'  => now(),
        ]);

        // Broadcast real-time update via Reverb.
        broadcast(new InvoiceStatusChanged($this));

        return $this;
    }

    /**
     * Derive and persist the invoice status from its lines' statuses.
     *
     * Per CLAUDE.md rule 3:
     *  - Invoice status is DERIVED — do not set it directly.
     *  - Never reject a whole invoice for one bad line.
     *
     * Derivation logic (updated for new pipeline):
     *  - Any line is mismatched   → Invoice is 'needs_review'
     *  - All lines are 'approved' → Invoice is 'approved'
     *  - All lines are 'matched'  → Invoice is 'matched'
     *  - Otherwise                → Invoice is 'extracting' (still processing)
     */
    public function syncStatusFromLines(): void
    {
        $statuses = $this->lines()->pluck('status')
            ->map(fn (string $s) => LineStatus::from($s));

        $derived = match (true) {
            $statuses->contains(fn (LineStatus $s) => $s->isMismatch())      => InvoiceStatus::NeedsReview,
            $statuses->every(fn (LineStatus $s) => $s === LineStatus::Approved) => InvoiceStatus::Approved,
            $statuses->every(fn (LineStatus $s) => $s === LineStatus::Matched)  => InvoiceStatus::Matched,
            default                                                              => InvoiceStatus::Extracting,
        };

        $this->update(['status' => $derived]);
    }
}
