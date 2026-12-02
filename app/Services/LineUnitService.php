<?php

namespace App\Services;

use App\Models\GoodsReceivedLine;
use App\Models\InvoiceLine;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Lets a reviewer say which size of a unit an invoice line was billed in. */
class LineUnitService
{
    public function __construct(
        private readonly PriceValidationService $prices,
    ) {}

    /** @return list<array{key: string, factor: float}> empty when there is nothing to choose */
    public function choices(InvoiceLine $line): array
    {
        $sizes = $line->item?->sizesOf((string) $line->uom) ?? [];

        // A single size equal to the billed unit leaves no choice.
        if ($sizes === [] || array_keys($sizes) === [strtolower(trim((string) $line->uom))]) {
            return [];
        }

        if (! $this->prices->canReprice($line->status) || GoodsReceivedLine::where('invoice_line_id', $line->id)->exists()) {
            return [];
        }

        return collect($sizes)
            ->map(fn ($factor, $key) => ['key' => $key, 'factor' => $factor])
            ->sortBy('factor')
            ->values()
            ->all();
    }

    /** @throws DomainException if the line is decided, received, or the unit is not one of its sizes */
    public function choose(InvoiceLine $line, string $uom, int $actorId): void
    {
        DB::transaction(function () use ($line, $uom, $actorId): void {
            $current = InvoiceLine::query()->lockForUpdate()->findOrFail($line->getKey());

            if (! in_array($uom, array_column($this->choices($current), 'key'), true)) {
                throw new DomainException(__('app.errors.unit_not_allowed'));
            }

            $from = $current->uom;
            $current->update(['uom' => $uom]);

            $current->invoice->events()->create([
                'actor_id'    => $actorId,
                'event_type'  => 'line_unit_confirmed',
                'from_status' => $current->status->value,
                'to_status'   => $current->status->value,
                'metadata'    => ['line_id' => $current->id, 'item_id' => $current->item_id, 'from_uom' => $from, 'to_uom' => $uom],
                'created_at'  => now(),
            ]);

            $this->prices->validate($current);
        });
    }
}
