<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Services\ItemService;
use DomainException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function __construct(
        private readonly ItemService $itemService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Items/Index', [
            'items' => $this->itemService->list(
                search: $request->query('search'),
                perPage: 20,
            ),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $this->itemService->create($request->validated());

        return redirect()->back()->with('success', __('app.items.created'));
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $this->itemService->update($item, $request->validated());

        return redirect()->back()->with('success', __('app.items.updated'));
    }

    public function destroy(Item $item): RedirectResponse
    {
        try {
            $this->itemService->delete($item);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('app.items.deleted'));
    }
}
