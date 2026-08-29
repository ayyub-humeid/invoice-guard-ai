<?php

namespace App\Models;

use App\Enums\LineStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'raw_item_text',
        'item_id',
        'quantity',
        'uom',
        'billed_price',    // integer minor units — CLAUDE.md convention
        'line_total',      // integer minor units
        'status',
        'mismatch_reason',
        'expected_price',  // integer minor units, nullable — alias of resolved_price
        'resolved_price',  // integer minor units, nullable — contract price compared against (Session 9)
        // Session 9 convention: billed_price − resolved_price.
        //   > 0  vendor OVER-billed (overcharge — flag red in the Review Center)
        //   < 0  vendor under-billed (rare — logged, not flagged)
        'variance_amount',
        'confidence',
    ];

    protected $casts = [
        'quantity'        => 'decimal:4',
        'confidence'      => 'decimal:4',
        'billed_price'    => 'integer',
        'line_total'      => 'integer',
        'expected_price'  => 'integer',
        'resolved_price'  => 'integer',
        'variance_amount' => 'integer',
        'status'          => LineStatus::class,
    ];

    /**
     * Quantity expressed in the matched item's base UOM.
     *
     * Extraction (Session 6) already normalises quantities to base units and item
     * matching (Session 8) confirms the base UOM, so this is currently just
     * `quantity`. Exposed as a named accessor so price-comparison code reads
     * against an explicit "already converted" contract (CLAUDE.md rule 5).
     */
    protected function quantityInBaseUom(): Attribute
    {
        return Attribute::get(fn (): float => (float) $this->quantity);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
