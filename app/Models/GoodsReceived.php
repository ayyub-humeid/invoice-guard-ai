<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceived extends Model
{
    use HasFactory;

    /**
     * GRN records are immutable once posted — no updated_at.
     * Per CLAUDE.md rule 2: Invoice != Goods Received. Stock changes only on GRN posting.
     * Per CLAUDE.md rule 8: MVP requires human approval before posting to the stock ledger.
     */
    public $timestamps = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'invoice_id',
        'invoice_line_id',
        'item_id',
        'quantity',
        'uom',
        'received_at',
        'received_by',
        'created_at',
    ];

    protected $casts = [
        'quantity'    => 'decimal:4',
        'received_at' => 'datetime',
        'created_at'  => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function invoiceLine(): BelongsTo
    {
        return $this->belongsTo(InvoiceLine::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Stock movements that were created when this GRN was posted to the ledger.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'source_id')
            ->where('source_type', self::class);
    }
}
