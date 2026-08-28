<?php

namespace App\Events;

use App\Models\Invoice;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InvoiceStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Invoice $invoice,
    ) {
    }

    /**
     * The channel the event should broadcast on.
     * Private channel — requires auth (handled in channels.php).
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("invoices.{$this->invoice->id}"),
        ];
    }

    /**
     * Data to broadcast to the client.
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->invoice->id,
            'status' => $this->invoice->status->value,
            'updated_at' => $this->invoice->updated_at->toISOString(),
        ];
    }

    public function broadcastAs(): string
    {
        return 'InvoiceStatusChanged';
    }
}
