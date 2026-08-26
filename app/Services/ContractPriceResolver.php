<?php

namespace App\Services;

use App\Models\Contract;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ContractPriceResolver
{
    /**
     * Resolves the applicable contract price for a given vendor, item, invoice date, and quantity.
     *
     * @param int $vendorId
     * @param int $itemId
     * @param Carbon $invoiceDateUtc
     * @param float $quantityInBaseUom
     * @return int|null The agreed price in minor units, or null if no contract applies.
     */
    public function resolve(int $vendorId, int $itemId, Carbon $invoiceDateUtc, float $quantityInBaseUom): ?int
    {
        $dateString = $invoiceDateUtc->toDateString();

        // Cache key includes vendor, item, date, and quantity.
        // Note: quantity is cast to string to handle floats, but caching by exact float 
        // could lead to cache misses. However, since the logic relies on tier matching,
        // it's safest to cache the exact result for the specific quantity requested.
        $cacheKey = "contract_price:{$vendorId}:{$itemId}:{$dateString}:" . (string) $quantityInBaseUom;

        return Cache::remember($cacheKey, 3600, function () use ($vendorId, $itemId, $dateString, $quantityInBaseUom) {
            // Step 1: Find the active contract for the vendor on the invoice date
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

            // Step 2: Find the corresponding line for the item
            $line = $contract->lines()->where('item_id', $itemId)->first();

            if (!$line) {
                return null;
            }

            // Step 3: Find the applicable tier based on quantity
            $tier = $line->tiers()
                ->where('min_qty', '<=', $quantityInBaseUom)
                ->orderByDesc('min_qty')
                ->first();

            if (!$tier) {
                return null; // Should not happen if min_qty=0 is enforced, but safe fallback
            }

            // Step 4: Handle free-goods deals (MVP: return agreed price immediately)
            // if ($line->free_goods_rule !== null) {
            //     return $tier->agreed_price;
            // }

            // Step 5: Return the resolved price
            return $tier->agreed_price;
        });
    }
}
