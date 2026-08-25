<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'item_id',
        'agreed_price',    // integer minor units — CLAUDE.md convention
        'valid_from',
        'valid_to',
        'qty_tier_min',
        'free_goods_rule',
    ];

    protected $casts = [
        'valid_from'      => 'date',
        'valid_to'        => 'date',
        'free_goods_rule' => 'array',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Scope: contracts effective on $date at or above $qty.
     *
     * Per CLAUDE.md rule 4: always compare against the price valid on the INVOICE DATE, not now().
     * Orders by qty_tier_min DESC so the highest qualifying tier is first.
     */
    public function scopeEffectiveOn(Builder $query, string $date, int $qty = 0): Builder
    {
        return $query
            ->where('valid_from', '<=', $date)
            ->where(function (Builder $q) use ($date) {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date);
            })
            ->where('qty_tier_min', '<=', $qty)
            ->orderByDesc('qty_tier_min'); // highest matching tier wins
    }
}
