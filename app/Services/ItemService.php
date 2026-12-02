<?php

namespace App\Services;

use App\Models\GoodsReceivedLine;
use App\Models\Item;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemService
{
    public function list(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Item::query()
            ->when($search, function ($query, $search) {
                // Uses pg_trgm GIN index for fuzzy matching on name.
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%")
                      ->orWhere('sku', 'ILIKE', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Short list for type-ahead pickers. */
    public function search(string $term, int $limit = 20): Collection
    {
        return Item::query()
            ->where('name', 'ILIKE', "%{$term}%")
            ->orWhere('sku', 'ILIKE', "%{$term}%")
            ->limit($limit)
            ->get(['id', 'name', 'sku', 'base_uom']);
    }

    public function create(array $data): Item
    {
        return Item::create($data);
    }

    /** @throws ValidationException if a unit that contracts or stock rely on would change */
    public function update(Item $item, array $data): Item
    {
        DB::transaction(function () use ($item, $data): void {
            // The row lock holds back new references until the change commits.
            Item::query()->whereKey($item->getKey())->lockForUpdate()->first();

            $this->guardUnitsInUse($item, $data);

            if (array_key_exists('uom_conversions', $data) && $item->stock_uom !== null) {
                $newConversions = $data['uom_conversions'] ?? [];
                $newBase = $data['base_uom'] ?? $item->base_uom;
                if ($item->stock_uom !== strtolower($newBase) && ! array_key_exists($item->stock_uom, $newConversions)) {
                    $data['stock_uom'] = null;
                }
            }

            $item->update($data);
        });

        return $item;
    }

    /**
     * Contract prices and stock quantities are expressed in these units, so
     * changing them would silently change what existing numbers mean. Adding a
     * conversion is always allowed.
     */
    private function guardUnitsInUse(Item $item, array $data): void
    {
        if (! $item->contractLines()->exists() && ! $item->stockMovements()->exists()) {
            return;
        }

        $base = strtolower($item->base_uom);

        if (isset($data['base_uom']) && strtolower($data['base_uom']) !== $base) {
            throw ValidationException::withMessages(['base_uom' => __('app.errors.base_uom_locked')]);
        }

        if (! array_key_exists('uom_conversions', $data)) {
            return;
        }

        $used = $item->contractLines()->whereNotNull('price_uom')->pluck('price_uom')
            ->merge(GoodsReceivedLine::where('item_id', $item->getKey())->distinct()->pluck('uom'))
            ->map(fn (string $uom) => strtolower(trim($uom)))
            ->unique()
            ->reject($base);

        $changed = (new Item(['base_uom' => $item->base_uom, 'uom_conversions' => $data['uom_conversions']]));

        foreach ($used as $uom) {
            $before = $item->toBaseUnits(1.0, $uom);
            $after  = $changed->toBaseUnits(1.0, $uom);

            if ($before !== null && ($after === null || abs($after - $before) > 0.000001)) {
                throw ValidationException::withMessages([
                    'uom_conversions' => __('app.errors.conversion_locked', ['uom' => Item::unitLabel($uom)]),
                ]);
            }
        }
    }

    /**
     * Only an unused item can be deleted: the database would otherwise delete its
     * contract lines and unlink its invoice lines.
     *
     * @throws DomainException if the item is on a contract, an invoice or the stock ledger
     */
    public function delete(Item $item): void
    {
        DB::transaction(function () use ($item): void {
            // The row lock holds back new references until the delete commits.
            Item::query()->whereKey($item->getKey())->lockForUpdate()->first();

            $contracts = $item->contractLines()->count();
            $invoices  = $item->invoiceLines()->count();

            if ($contracts > 0 || $invoices > 0 || $item->stockMovements()->exists()) {
                throw new DomainException(__('app.errors.item_in_use', [
                    'item'      => $item->name,
                    'contracts' => $contracts,
                    'invoices'  => $invoices,
                ]));
            }

            $item->delete();
        });
    }
}
