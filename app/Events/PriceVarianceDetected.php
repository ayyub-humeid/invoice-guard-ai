<?php

namespace App\Events;

use App\Models\Invoice;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Emitted by PriceValidationJob when a price validation run finds one or more
 * lines billed above/below the agreed contract price.
 *
 * The frontend uses this (alongside InvoiceStatusChanged) to light up the
 * variance badge / card and route the invoice into the Review Center, largest
 * overcharge first.
 */
class PriceVarianceDetected implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  int  $mismatchCount  number of lines with a price variance
     * @param  int  $totalVariance  sum of line variance_amount (minor units; >0 = net overcharge)
     * @param  array<int,array{line_id:int,item_id:int|null,billed_price:int,contract_price:int,variance_amount:int}>  $lines
     *         variance lines, sorted by variance_amount DESC (largest overcharge first)
     */
    public function __construct(
        public readonly Invoice $invoice,
        public readonly int $mismatchCount,
        public readonly int $totalVariance,
        public readonly array $lines,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("invoices.{$this->invoice->id}"),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'id'             => $this->invoice->id,
            'status'         => $this->invoice->status->value,
            'mismatch_count' => $this->mismatchCount,
            'total_variance' => $this->totalVariance,
            'lines'          => $this->lines,
        ];
    }

    public function broadcastAs(): string
    {
        return 'PriceVarianceDetected';
    }
}
