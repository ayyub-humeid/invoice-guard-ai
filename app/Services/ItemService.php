<?php

namespace App\Services;

use App\Models\Item;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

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

    public function delete(Item $item): void
    {
        $item->delete();
    }
}
