<?php

namespace App\Services\Pricing;

/** The contract line that applies to an invoice line, with the tier its quantity reaches. */
final readonly class ContractPrice
{
    public function __construct(
        public int $contractId,
        public ?string $contractNumber,
        public ?string $validFrom,
        public ?string $validTo,
        /** Unit the price and tier quantity are agreed in; null = the item's base unit. */
        public ?string $uom,
        /** Base units in one price unit; null when the item has no conversion for it. */
        public ?float $factor,
        /** Agreed price per price unit, minor units; null when no tier applies. */
        public ?int $price,
        /** Minimum quantity of the applied tier, in price units. */
        public ?int $minQty,
    ) {}
}
