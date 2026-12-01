<?php

namespace App\Services;

use App\Models\GoodsReceived;
use App\Models\Vendor;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class VendorService
{
    public function list(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        return Vendor::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%")
                      ->orWhere('tax_number', 'ILIKE', "%{$search}%")
                      ->orWhere('contact_email', 'ILIKE', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Vendor
    {
        return Vendor::create($data);
    }

    public function update(Vendor $vendor, array $data): Vendor
    {
        $vendor->update($data);

        return $vendor;
    }

    /**
     * Only an unused vendor can be deleted: the database would otherwise delete
     * its contracts and remove it from its invoices.
     *
     * @throws DomainException if the vendor has contracts, invoices or goods received
     */
    public function delete(Vendor $vendor): void
    {
        DB::transaction(function () use ($vendor): void {
            // The row lock holds back new references until the delete commits.
            Vendor::query()->whereKey($vendor->getKey())->lockForUpdate()->first();

            $contracts = $vendor->contracts()->count();
            $invoices  = $vendor->invoices()->count();

            if ($contracts > 0 || $invoices > 0 || GoodsReceived::where('vendor_id', $vendor->getKey())->exists()) {
                throw new DomainException(__('app.errors.vendor_in_use', [
                    'vendor'    => $vendor->name,
                    'contracts' => $contracts,
                    'invoices'  => $invoices,
                ]));
            }

            $vendor->delete();
        });
    }
}
