<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();

        return Inertia::render('Inventory/Index', [
            'items'   => $this->inventory->list($search === '' ? null : $search),
            'filters' => ['search' => $search],
        ]);
    }

    public function show(Item $item): Response
    {
        return Inertia::render('Inventory/Show', [
            'item'    => $item->only(['id', 'name', 'sku', 'base_uom']),
            'balance' => $this->inventory->onHand($item->id),
            'history' => $this->inventory->history($item->id)->values(),
        ]);
    }
}
