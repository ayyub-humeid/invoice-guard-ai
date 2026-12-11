<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * One invoice line's worth of a physical delivery.
 *
 * Append-only (no updated_at). accepted_qty = received - damaged; accepted_base
 * = accepted * factor and is what enters stock_movements.
 */
class GoodsReceivedLine extends Model
{
    use BelongsToCompany;
    use HasFactory;

    public $timestamps = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'goods_received_id',
        'invoice_line_id',
        'item_id',
        'received_qty',
        'received_loose',
        'damaged_qty',
        'damaged_loose',
        'accepted_qty',
        'uom',
        'factor',
        'received_base',
        'accepted_base',
        'note',
        'created_at',
    ];

    protected $casts = [
        'received_qty'  => 'decimal:4',
        'damaged_qty'   => 'decimal:4',
        'accepted_qty'  => 'decimal:4',
        'factor'        => 'decimal:4',
        'accepted_base' => 'decimal:4',
        'received_loose' => 'decimal:4',
        'damaged_loose' => 'decimal:4',
        'received_base' => 'decimal:4',
        'created_at'    => 'datetime',
    ];

    public function goodsReceived(): BelongsTo
    {
        return $this->belongsTo(GoodsReceived::class);
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'source');
    }
}
