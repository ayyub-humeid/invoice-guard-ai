<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceived extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $table = 'goods_received';

    /**
     * GRN records are immutable once posted — no updated_at.
     * Per CLAUDE.md rule 2: Invoice != Goods Received. Stock changes only on GRN posting.
     * Per CLAUDE.md rule 8: MVP requires human approval before posting to the stock ledger.
     */
    public $timestamps = false;
    const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::creating(function (GoodsReceived $goodsReceived) {
            if (empty($goodsReceived->received_by)) {
                throw new \InvalidArgumentException(
                    'GoodsReceived requires a received_by user ID (human approval required per CLAUDE.md rule 8).'
                );
            }
        });
    }

    /**
     * Validation rules for creating a GoodsReceived (GRN) record.
     * Per CLAUDE.md rule 8: received_by is strictly required.
     */
    public static function rules(): array
    {
        return [
            'invoice_id'      => ['required', 'exists:invoices,id'],
            'invoice_line_id' => ['required', 'exists:invoice_lines,id'],
            'item_id'         => ['required', 'exists:items,id'],
            'quantity'        => ['required', 'numeric', 'gt:0'],
            'uom'             => ['required', 'string', 'max:20'],
            'received_at'     => ['required', 'date'],
            'received_by'     => ['required', 'exists:users,id'],
        ];
    }

    protected $fillable = [
        'invoice_id',
        'vendor_id',
        'invoice_line_id',  // legacy — single-line GRNs; Session 11 uses goods_received_lines
        'item_id',          // legacy
        'quantity',         // legacy
        'uom',              // legacy
        'received_at',
        'received_by',
        'note',
        'idempotency_key',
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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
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

    public function lines(): HasMany
    {
        return $this->hasMany(GoodsReceivedLine::class);
    }
}
