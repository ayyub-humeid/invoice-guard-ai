<?php

namespace App\Services;

use App\Models\Item;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * InventoryService — Session 11
 *
 * There is NO stored stock balance (CLAUDE.md rule 1). Every on-hand number is
 * derived from a SUM over the stock_movements ledger. Corrections post a new
 * row with a negative qty_delta (and a reason in metadata) — never an edit or
 * delete of an existing one.
 *
 * Reads are not cached: the list is searched and paged, and a receipt must
 * show at once.
 */
class InventoryService
{
    private const PER_PAGE = 20;

    /**
     * Items that have stock records, with their balance, searched by name or SKU.
     * A zero balance is still listed.
     */
    public function list(?string $search = null): LengthAwarePaginator
    {
        // % and _ typed by the user are text, not wildcards.
        $term = $search === null ? null : '%'.addcslashes($search, '%_\\').'%';

        return Item::query()
            ->select(['id', 'name', 'sku', 'base_uom', 'uom_conversions', 'stock_uom'])
            ->whereHas('stockMovements')
            ->when($term, fn (Builder $query) => $query->where(
                fn (Builder $match) => $match->where('name', 'ILIKE', $term)->orWhere('sku', 'ILIKE', $term),
            ))
            ->withSum('stockMovements as on_hand', 'qty_delta')
            ->withMax('stockMovements as last_movement_at', 'occurred_at')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Item $item): array => [
                'id'               => $item->id,
                'name'             => $item->name,
                'sku'              => $item->sku,
                'base_uom'         => $item->base_uom,
                'uom_conversions'  => $item->uom_conversions,
                'stock_uom'        => $item->stock_uom,
                'on_hand'          => (float) $item->on_hand,
                'last_movement_at' => $item->last_movement_at
                    ? Carbon::parse($item->last_movement_at)->toIso8601String()
                    : null,
            ]);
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
}
