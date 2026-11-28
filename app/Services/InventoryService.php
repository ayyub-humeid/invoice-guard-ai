<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * InventoryService — Session 11
 *
 * There is NO stored stock balance (CLAUDE.md rule 1). Every on-hand number is
 * derived from a SUM over the stock_movements ledger. Corrections post a new
 * row with a negative qty_delta (and a reason in metadata) — never an edit or
 * delete of an existing one.
 *
 * Reads are cached for 60s to blunt dashboard storms; receiving invalidates
 * the whole cache, which is fine for the MVP (one write per delivery).
 */
class InventoryService
{
    private const CURRENT_CACHE = 'inventory:current';
    private const TTL_SECONDS   = 60;

    /**
     * Current on-hand balance per item.
     *
     * @return Collection<int,array{item_id:int,name:string,base_uom:string,on_hand:float}>
     */
    public function current(): Collection
    {
        return Cache::remember(self::CURRENT_CACHE, self::TTL_SECONDS, function (): Collection {
            return DB::table('stock_movements')
                ->join('items', 'items.id', '=', 'stock_movements.item_id')
                ->groupBy('items.id', 'items.name', 'items.base_uom')
                ->selectRaw('items.id AS item_id, items.name, items.base_uom, SUM(stock_movements.qty_delta) AS on_hand')
                ->orderBy('items.name')
                ->get()
                ->map(fn ($row) => [
                    'item_id'  => (int) $row->item_id,
                    'name'     => $row->name,
                    'base_uom' => $row->base_uom,
                    'on_hand'  => (float) $row->on_hand,
                ]);
        });
    }

    /** On-hand balance for a single item (bypasses the aggregate cache). */
    public function onHand(int $itemId): float
    {
        return (float) StockMovement::where('item_id', $itemId)->sum('qty_delta');
    }

    /**
     * Full movement history for an item with a running balance column.
     *
     * @return Collection<int,array{id:int,qty_delta:float,uom:string,source_type:string,source_id:int,occurred_at:string,balance:float}>
     */
    public function history(int $itemId): Collection
    {
        $balance = 0.0;

        return StockMovement::where('item_id', $itemId)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get()
            ->map(function (StockMovement $row) use (&$balance): array {
                $delta    = (float) $row->qty_delta;
                $balance += $delta;

                return [
                    'id'          => $row->id,
                    'qty_delta'   => $delta,
                    'uom'         => $row->uom,
                    'source_type' => $row->source_type,
                    'source_id'   => (int) $row->source_id,
                    'occurred_at' => $row->occurred_at?->toIso8601String(),
                    'balance'     => $balance,
                ];
            });
    }

    /** Called from ReceivingService after a receipt posts; a light-handed cache bust. */
    public function invalidate(): void
    {
        Cache::forget(self::CURRENT_CACHE);
    }
}
