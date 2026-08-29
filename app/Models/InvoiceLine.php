<?php

namespace App\Models;

use App\Enums\LineStatus;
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
        'expected_price',  // integer minor units, nullable
        'variance_amount', // integer minor units, nullable; negative = overcharge
        'confidence',
    ];

    protected $casts = [
        'quantity'        => 'decimal:4',
        'confidence'      => 'decimal:4',
        'status'          => LineStatus::class,
        'billed_price'    => 'integer',
        'line_total'      => 'integer',
        'expected_price'  => 'integer',
        'variance_amount' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
