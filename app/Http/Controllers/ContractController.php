<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveContractRequest;
use App\Models\Contract;
use App\Models\Vendor;
use App\Models\Item;
use App\Services\ContractService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class ContractController extends Controller
{
    protected ContractService $contractService;

    public function __construct(ContractService $contractService)
    {
        $this->contractService = $contractService;
    }

    public function index(Request $request)
    {
        $query = Contract::with('vendor')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('contract_number', 'ilike', "%{$search}%")
                  ->orWhereHas('vendor', function ($q) use ($search) {
                      $q->where('name', 'ilike', "%{$search}%");
                  });
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $contracts = $query->paginate(10)->withQueryString();

        $vendors = Vendor::orderBy('name')->get(['id', 'name']);

        return Inertia::render('Contracts/Index', [
            'contracts' => $contracts,
            'vendors'   => $vendors,
            'filters'   => $request->only(['search', 'vendor_id', 'status']),
        ]);
    }

    public function show(Contract $contract)
    {
        $contract->load(['vendor', 'lines.item', 'lines.tiers']);
        $items = Item::orderBy('name')->get(['id', 'name', 'sku', 'base_uom', 'uom_conversions']);

        return Inertia::render('Contracts/Show', [
            'contract' => $contract,
            'items'    => $items,
        ]);
    }

    public function store(SaveContractRequest $request)
    {
        try {
            $contract = $this->contractService->createContract($request->validated());
            return redirect()->route('contracts.show', $contract->id)->with('success', __('app.contracts.created'));
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['valid_from' => $e->getMessage()]);
        }
    }

    public function update(SaveContractRequest $request, Contract $contract)
    {
        try {
            $this->contractService->updateContract($contract, $request->validated());
            return back()->with('success', __('app.contracts.updated'));
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['valid_from' => $e->getMessage()]);
        }
    }

    public function destroy(Contract $contract)
    {
        $this->contractService->deleteContract($contract);
        return redirect()->route('contracts.index')->with('success', __('app.contracts.deleted'));
    }
}
