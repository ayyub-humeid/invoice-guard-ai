<?php

namespace App\Models;

use App\Observers\ItemObserver;
use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(ItemObserver::class)]
class Item extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'base_uom',
        'uom_conversions',
        'stock_uom',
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

    /** Translated unit name; a size variant such as carton_24 reads "Carton 24". */
    public static function unitLabel(string $uom): string
    {
        preg_match('/^(.+?)(?:_(\d+(?:p\d+)?))?$/', $uom, $parts);
        $label = __('app.uom.' . ($parts[1] ?? $uom));

        return isset($parts[2]) ? $label . ' ' . str_replace('p', '.', $parts[2]) : $label;
    }

    /** Every size of the unit, e.g. carton and carton_24 => factor. */
    public function sizesOf(string $uom): array
    {
        $unit = fn (string $key): string => preg_replace('/_\d+(p\d+)?$/', '', strtolower(trim($key)));

        return array_filter(
            $this->uom_conversions ?? [],
            fn (string $key): bool => $unit($key) === $unit($uom),
            ARRAY_FILTER_USE_KEY,
        );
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
