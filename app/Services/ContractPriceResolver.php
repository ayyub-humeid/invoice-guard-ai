<?php

namespace App\Services;

use App\Models\Contract;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ContractPriceResolver
{
    /**
     * TTL on the price cache entry. Writes to a vendor's contracts bump the
     * vendor's version counter, which makes old cache keys unreachable — the
     * TTL is just a long-lived fallback for orphaned keys to expire.
     */
    public const CACHE_TTL = 3600;

    /**
     * Resolves the applicable contract price for a given vendor, item, invoice date, and quantity.
     *
     * The cache key is version-stamped per vendor so that a contract write (see
     * {@see self::invalidate()}) makes every cached price for that vendor stale
     * without needing a cache driver that supports tags or wildcard deletes.
     *
     * @return int|null  Agreed price in minor units, null if no contract applies.
     */
    public function resolve(int $vendorId, int $itemId, Carbon $invoiceDateUtc, float $quantityInBaseUom): ?int
    {
        $dateString = $invoiceDateUtc->toDateString();
        $version    = Cache::get(self::versionKey($vendorId), 1);
        $cacheKey   = "contract_price:v{$version}:{$vendorId}:{$itemId}:{$dateString}:" . (string) $quantityInBaseUom;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($vendorId, $itemId, $dateString, $quantityInBaseUom) {
            // Step 1: active contract for this vendor on the invoice date.
            $contract = Contract::where('vendor_id', $vendorId)
                ->where('valid_from', '<=', $dateString)
                ->where(function ($q) use ($dateString) {
                    $q->whereNull('valid_to')->orWhere('valid_to', '>=', $dateString);
                })
                ->orderByDesc('valid_from')
                ->first();

            if (!$contract) {
                return null;
            }

            // Step 2: the line for this item.
            $line = $contract->lines()->where('item_id', $itemId)->first();

            if (!$line) {
                return null;
            }

            // Step 3: the highest tier the quantity reaches.
            $tier = $line->tiers()
                ->where('min_qty', '<=', $quantityInBaseUom)
                ->orderByDesc('min_qty')
                ->first();

            if (!$tier) {
                return null; // quantity is below the contract minimum
            }

            return $tier->agreed_price;
        });
    }

    /**
     * Bump the cached-price version for a vendor so that every cached price for
     * their contracts becomes unreachable. Called by ContractService whenever
     * a contract is created, updated or deleted.
     */
    public function invalidate(int $vendorId): void
    {
        $key = self::versionKey($vendorId);
        Cache::put($key, (int) Cache::get($key, 1) + 1);
    }

    private static function versionKey(int $vendorId): string
    {
        return "contract_price_version:{$vendorId}";
    }
}
