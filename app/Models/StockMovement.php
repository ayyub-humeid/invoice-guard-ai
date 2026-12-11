<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockMovement extends Model
{
    use BelongsToCompany;
    use HasFactory;

    /**
     * APPEND-ONLY — no updated_at per CLAUDE.md rule 1.
     * Stock balance is NEVER stored. Always derive with: SUM(qty_delta) WHERE item_id = ?
     * NEVER add quantity_on_hand here or anywhere.
     */
    public $timestamps = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'item_id',
        'qty_delta',    // positive = inbound, negative = outbound / correction
        'uom',
        'source_type',  // e.g. App\Models\GoodsReceived
        'source_id',
        'unit_cost',    // integer minor units per base UOM — CLAUDE.md convention
        'total_cost',   // integer minor units for the whole movement, at the billed price
        'movement_uom', // the unit the worker counted in (nullable; null = base unit)
        'movement_qty', // count in that unit (nullable)
        'occurred_at',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'qty_delta'     => 'decimal:4',
        'total_cost'    => 'integer',
        'movement_qty'  => 'decimal:4',
        'occurred_at' => 'datetime',
        'created_at'  => 'datetime',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Polymorphic source — currently GoodsReceived; extensible to ManualAdjustment, etc.
     * Per CLAUDE.md rule 8: MVP only posts via GoodsReceived with human approval.
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }
}
