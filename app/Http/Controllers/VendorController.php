<?php

namespace App\Http\Controllers;

use App\Http\Requests\VendorRequest;
use App\Models\Vendor;
use App\Services\VendorService;
use DomainException;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function __construct(
        private readonly VendorService $vendorService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Vendors/Index', [
            'vendors' => $this->vendorService->list(
                search: $request->query('search'),
                perPage: 20,
            ),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(VendorRequest $request): RedirectResponse
    {
        $this->vendorService->create($request->validated());

        return redirect()->back()->with('success', __('app.vendors.created'));
    }

    public function update(VendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $this->vendorService->update($vendor, $request->validated());

        return redirect()->back()->with('success', __('app.vendors.updated'));
    }

    public function destroy(Vendor $vendor): RedirectResponse
    {
        try {
            $this->vendorService->delete($vendor);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('app.vendors.deleted'));
    }
}
