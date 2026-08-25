<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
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
     * Derive and persist the invoice status from its lines' statuses.
     *
     * Per CLAUDE.md rule 3:
     *  - Invoice status is DERIVED — do not set it directly.
     *  - Never reject a whole invoice for one bad line.
     *
     * Derivation logic:
     *  - Any line is mismatched   → Invoice is 'mismatched'
     *  - All lines are 'approved' → Invoice is 'approved'
     *  - All lines are 'matched'  → Invoice is 'matched'
     *  - Otherwise                → Invoice is 'processing'
     */
    public function syncStatusFromLines(): void
    {
        $statuses = $this->lines()->pluck('status')
            ->map(fn (string $s) => LineStatus::from($s));

        $derived = match (true) {
            $statuses->contains(fn (LineStatus $s) => $s->isMismatch())      => InvoiceStatus::Mismatched,
            $statuses->every(fn (LineStatus $s) => $s === LineStatus::Approved) => InvoiceStatus::Approved,
            $statuses->every(fn (LineStatus $s) => $s === LineStatus::Matched)  => InvoiceStatus::Matched,
            default                                                              => InvoiceStatus::Processing,
        };

        $this->update(['status' => $derived]);
    }
}
