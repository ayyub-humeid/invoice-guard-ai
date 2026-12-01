<?php

namespace App\Services;

use App\Models\Item;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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

    public function update(Item $item, array $data): Item
    {
        $item->update($data);

        return $item;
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
