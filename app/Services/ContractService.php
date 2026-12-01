<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\ContractLine;
use App\Models\ContractLineTier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContractService
{
    public function __construct(
        private readonly ContractPriceResolver $resolver,
        private readonly PriceValidationService $prices,
    ) {
    }

    /**
     * Create a new contract with lines and tiers.
     */
    public function createContract(array $data): Contract
    {
        $contract = DB::transaction(function () use ($data) {
            if (($data['status'] ?? 'active') === 'active') {
                $this->validateDateOverlap($data['vendor_id'], $data['valid_from'], $data['valid_to'] ?? null);
            }

            $contract = Contract::create([
                'vendor_id'       => $data['vendor_id'],
                'contract_number' => $data['contract_number'],
                'valid_from'      => $data['valid_from'],
                'valid_to'        => $data['valid_to'] ?? null,
                'currency'        => $data['currency'] ?? 'SAR',
                'status'          => $data['status'] ?? 'active',
                'notes'           => $data['notes'] ?? null,
            ]);

            if (isset($data['lines']) && is_array($data['lines'])) {
                $this->syncLines($contract, $data['lines']);
            }

            return $contract->load('lines.tiers', 'vendor');
        });

        $this->applyPriceChange($contract->vendor_id);

        return $contract;
    }

    /**
     * Update an existing contract, syncing lines and tiers.
     */
    public function updateContract(Contract $contract, array $data): Contract
    {
        $contract = DB::transaction(function () use ($contract, $data) {
            // Checked on every save that leaves the contract active, so reactivating is checked too.
            if (($data['status'] ?? $contract->status) === 'active') {
                $validFrom = $data['valid_from'] ?? $contract->valid_from->toDateString();
                $validTo = array_key_exists('valid_to', $data) ? $data['valid_to'] : $contract->valid_to?->toDateString();
                $this->validateDateOverlap($contract->vendor_id, $validFrom, $validTo, $contract->id);
            }

            $contract->update([
                'contract_number' => $data['contract_number'] ?? $contract->contract_number,
                'valid_from'      => $data['valid_from'] ?? $contract->valid_from,
                'valid_to'        => array_key_exists('valid_to', $data) ? $data['valid_to'] : $contract->valid_to,
                'currency'        => $data['currency'] ?? $contract->currency,
                'status'          => $data['status'] ?? $contract->status,
                'notes'           => $data['notes'] ?? $contract->notes,
            ]);

            if (isset($data['lines']) && is_array($data['lines'])) {
                $this->syncLines($contract, $data['lines']);
            }

            return $contract->load('lines.tiers', 'vendor');
        });

        $this->applyPriceChange($contract->vendor_id);

        return $contract;
    }

    /**
     * Delete a contract.
     */
    public function deleteContract(Contract $contract): bool
    {
        $vendorId = $contract->vendor_id;

        $deleted = DB::transaction(function () use ($contract) {
            return $contract->delete();
        });

        $this->applyPriceChange($vendorId);

        return $deleted;
    }

    /** After the contract is committed: drop cached prices, then re-check waiting lines. */
    private function applyPriceChange(int $vendorId): void
    {
        $this->resolver->invalidate($vendorId);
        $this->prices->revalidateVendor($vendorId);
    }

    /**
     * Sync lines and tiers for a contract.
     */
    protected function syncLines(Contract $contract, array $linesData): void
    {
        // For simplicity in MVP, we drop existing lines and recreate them 
        // to avoid complex diffing. Since it's inside a transaction, this is safe.
        // In a high-volume production app, we would diff and selectively insert/update/delete.
        $contract->lines()->delete();

        foreach ($linesData as $lineData) {
            $line = $contract->lines()->create([
                'item_id'         => $lineData['item_id'],
                'price_uom'       => strtolower(trim((string) ($lineData['price_uom'] ?? ''))) ?: null,
                'free_goods_rule' => $lineData['free_goods_rule'] ?? null,
                'notes'           => $lineData['notes'] ?? null,
            ]);

            if (isset($lineData['tiers']) && is_array($lineData['tiers'])) {
                // The lowest tier may start above 0: smaller quantities have no contract price.
                foreach ($lineData['tiers'] as $tierData) {
                    $line->tiers()->create([
                        'min_qty'      => (int) $tierData['min_qty'],
                        'agreed_price' => (int) $tierData['agreed_price'],
                    ]);
                }
            } else {
                throw new InvalidArgumentException(__('app.errors.contract_no_tiers'));
            }
        }
    }

    /**
     * Validate that the contract dates do not overlap another active contract of this vendor.
     * Inactive contracts set no price, so their dates are free.
     */
    protected function validateDateOverlap(int $vendorId, string $validFrom, ?string $validTo, ?int $excludeContractId = null): void
    {
        $query = Contract::where('vendor_id', $vendorId)->where('status', 'active');
        
        if ($excludeContractId) {
            $query->where('id', '!=', $excludeContractId);
        }

        // Logic for overlap:
        // (A_start <= B_end OR B_end IS NULL) AND (A_end >= B_start OR A_end IS NULL)
        $query->where(function ($q) use ($validFrom, $validTo) {
            $q->where(function ($q1) use ($validFrom) {
                // new_from <= old_to OR old_to IS NULL
                $q1->where('valid_to', '>=', $validFrom)
                   ->orWhereNull('valid_to');
            });
            
            if ($validTo !== null) {
                $q->where('valid_from', '<=', $validTo);
            }
        });

        if ($query->exists()) {
            throw new InvalidArgumentException(__('app.errors.contract_overlap'));
        }
    }
}
