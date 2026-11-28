<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\InventoryService;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(): Response
    {
        return Inertia::render('Inventory/Index', [
            'items' => $this->inventory->current()->values(),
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
