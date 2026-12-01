<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Item;
use App\Services\Pricing\ContractPrice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ContractPriceResolver
{
    /**
     * TTL on the contract cache entry. Writes to a vendor's contracts bump the
     * vendor's version counter, which makes old cache keys unreachable — the
     * TTL is just a long-lived fallback for orphaned keys to expire.
     */
    public const CACHE_TTL = 3600;

    /**
     * The contract line for a vendor and item on the invoice date, and the tier
     * the quantity reaches. Tier quantities and prices are in the line's price
     * unit, so the quantity (given in base units) is compared after conversion.
     *
     * Only contract data is cached: the unit factor is read from the item on
     * every call, so a changed conversion applies immediately.
     *
     * @return ContractPrice|null  Null when no contract line applies.
     */
    public function resolve(int $vendorId, Item $item, Carbon $invoiceDateUtc, float $quantityInBaseUom): ?ContractPrice
    {
        $terms = $this->terms($vendorId, (int) $item->id, $invoiceDateUtc->toDateString());

        if ($terms === null) {
            return null;
        }

        $uom    = $this->priceUom($item, $terms['price_uom']);
        $factor = $uom === null ? 1.0 : $item->toBaseUnits(1.0, $uom);
        $tier   = null;

        if ($factor !== null) {
            // Tiers are ordered highest first; the tolerance absorbs float noise at a boundary.
            foreach ($terms['tiers'] as $candidate) {
                if ($candidate['min_qty'] * $factor <= $quantityInBaseUom + 0.000001) {
                    $tier = $candidate;
                    break;
                }
            }
        }

        return new ContractPrice(
            contractId: $terms['contract_id'],
            contractNumber: $terms['contract_number'],
            validFrom: $terms['valid_from'],
            validTo: $terms['valid_to'],
            uom: $uom,
            factor: $factor,
            price: $tier['agreed_price'] ?? null,
            minQty: $tier['min_qty'] ?? null,
        );
    }

    /**
     * Bump the cached version for a vendor so that every cached entry for their
     * contracts becomes unreachable. Called by ContractService whenever a
     * contract is created, updated or deleted.
     */
    public function invalidate(int $vendorId): void
    {
        $key = self::versionKey($vendorId);
        Cache::put($key, (int) Cache::get($key, 1) + 1);
    }

    /** Null when the price unit is the item's base unit. */
    private function priceUom(Item $item, ?string $uom): ?string
    {
        $uom = strtolower(trim((string) $uom));

        return $uom === '' || $uom === strtolower($item->base_uom) ? null : $uom;
    }

    /** @return array<string, mixed>|null */
    private function terms(int $vendorId, int $itemId, string $dateString): ?array
    {
        $version  = Cache::get(self::versionKey($vendorId), 1);
        $cacheKey = "contract_terms:v{$version}:{$vendorId}:{$itemId}:{$dateString}";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vendorId, $itemId, $dateString): ?array {
            // Step 1: active contract for this vendor on the invoice date.
            $contract = Contract::where('vendor_id', $vendorId)
                ->where('valid_from', '<=', $dateString)
                ->where(function ($q) use ($dateString) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>=', $dateString);
                })
                ->orderByDesc('valid_from')
                ->first();

            // Step 2: the line for this item.
            $line = $contract?->lines()->where('item_id', $itemId)->first();

            if ($line === null) {
                return null;
            }

            // Step 3: its tiers, highest first.
            return [
                'contract_id'     => $contract->id,
                'contract_number' => $contract->contract_number,
                'valid_from'      => $contract->valid_from?->toDateString(),
                'valid_to'        => $contract->valid_to?->toDateString(),
                'price_uom'       => $line->price_uom,
                'tiers'           => $line->tiers()->orderByDesc('min_qty')->get()
                    ->map(fn ($tier) => ['min_qty' => (int) $tier->min_qty, 'agreed_price' => (int) $tier->agreed_price])
                    ->all(),
            ];
        });
    }

    private static function versionKey(int $vendorId): string
    {
        return "contract_price_version:{$vendorId}";
    }
}
