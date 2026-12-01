<?php

namespace App\Models;

use App\Observers\ItemObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(ItemObserver::class)]
class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'base_uom',
        'uom_conversions',
        // 'embedding' is intentionally excluded from mass-assignment;
        // it is written only by the AI queue job via direct update.
    ];

    protected $casts = [
        // {"carton": 24, "box": 12} means 1 carton = 24 base units of base_uom.
        'uom_conversions' => 'array',
    ];

    /** An item reaches its contracts through their lines. */
    public function contractLines(): HasMany
    {
        return $this->hasMany(ContractLine::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(VendorItemAlias::class);
    }

    public function invoiceLines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function goodsReceived(): HasMany
    {
        return $this->hasMany(GoodsReceived::class);
    }

    /**
     * Convert a quantity in $fromUom to this item's base_uom quantity.
     * Per CLAUDE.md rule 5: always convert UOM before any price comparison.
     *
     * @return float|null Null if the conversion factor is not defined.
     */
    public function toBaseUnits(float $qty, string $fromUom): ?float
    {
        $from = strtolower(trim($fromUom));

        if ($from === strtolower($this->base_uom)) {
            return $qty;
        }

        $factor = (float) (($this->uom_conversions ?? [])[$from] ?? 0);

        return $factor > 0 ? $qty * $factor : null;
    }
}
