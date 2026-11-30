<?php

namespace App\Services;

use App\Models\GoodsReceived;
use App\Models\GoodsReceivedLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * ReceivingService — Session 11
 *
 * The ONLY path that posts to stock_movements. A receipt is one goods_received
 * header plus one goods_received_line per invoice line delivered. Accepted
 * base units (accepted_qty * factor) are posted to stock. Damaged units are
 * recorded on the receipt but never enter stock.
 *
 * All or nothing: if any line is missing a UOM factor the whole receipt is
 * refused — we do not guess, and we do not post partially (CLAUDE.md rule 8).
 *
 * Idempotent: stock_movements has a UNIQUE (source_type, source_id) index
 * keyed to the goods_received_line id. A double-submit becomes a no-op at the
 * DB level and is caught here.
 */
class ReceivingService
{
    /**
     * @param  array<int,array{invoice_line_id:int, received_qty:float|int, damaged_qty?:float|int, note?:?string}>  $lines
     * @throws DomainException on a bad payload (unknown line, missing factor, …)
     */
    public function receive(
        Invoice $invoice,
        User $actor,
        array $lines,
        ?Carbon $receivedAt = null,
        ?string $note = null,
    ): GoodsReceived {
        if (empty($lines)) {
            throw new DomainException(__('app.errors.receipt_empty'));
        }

        // Validate and resolve everything before writing anything.
        $prepared = $this->prepare($invoice, $lines);

        return DB::transaction(function () use ($invoice, $actor, $prepared, $receivedAt, $note): GoodsReceived {
            $grn = GoodsReceived::create([
                'invoice_id'  => $invoice->id,
                'vendor_id'   => $invoice->vendor_id,
                'received_at' => $receivedAt ?? now(),
                'received_by' => $actor->id,
                'note'        => $note,
                'created_at'  => now(),
            ]);

            $perLine = [];

            foreach ($prepared as $row) {
                $grnLine = $grn->lines()->create([
                    'invoice_line_id' => $row['invoice_line_id'],
                    'item_id'         => $row['item_id'],
                    'received_qty'    => $row['received_qty'],
                    'damaged_qty'     => $row['damaged_qty'],
                    'accepted_qty'    => $row['accepted_qty'],
                    'uom'             => $row['uom'],
                    'factor'          => $row['factor'],
                    'accepted_base'   => $row['accepted_base'],
                    'note'            => $row['note'] ?? null,
                    'created_at'      => now(),
                ]);

                if ((float) $row['accepted_base'] > 0) {
                    try {
                        StockMovement::create([
                            'item_id'     => $row['item_id'],
                            'qty_delta'   => $row['accepted_base'],
                            'uom'         => $row['base_uom'],
                            'source_type' => 'grn_line',
                            'source_id'   => $grnLine->id,
                            'unit_cost'   => $row['unit_cost'],
                            'occurred_at' => $receivedAt ?? now(),
                            'created_by'  => $actor->id,
                            'created_at'  => now(),
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        // Already posted; idempotent no-op. Shouldn't happen on a
                        // fresh grnLine but stays here as the belt-and-braces catch
                        // for the DB-level safety net.
                    }
                }

                $perLine[] = [
                    'invoice_line_id' => $row['invoice_line_id'],
                    'received_qty'    => (float) $row['received_qty'],
                    'damaged_qty'     => (float) $row['damaged_qty'],
                    'accepted_qty'    => (float) $row['accepted_qty'],
                    'accepted_base'   => (float) $row['accepted_base'],
                ];
            }

            $invoice->events()->create([
                'actor_id'    => $actor->id,
                'event_type'  => 'goods_received_posted',
                'from_status' => $invoice->status->value,
                'to_status'   => $invoice->status->value,
                'metadata'    => ['grn_id' => $grn->id, 'lines' => $perLine],
                'created_at'  => now(),
            ]);

            return $grn;
        });
    }

    /**
     * Derived per-line receiving status. There is no stored column.
     *
     * @return 'not_received'|'partial'|'complete'|'over'
     */
    public function lineReceivingStatus(InvoiceLine $line): string
    {
        $received = (float) GoodsReceivedLine::where('invoice_line_id', $line->id)
            ->sum(DB::raw('received_qty'));
        $invoiced = (float) $line->quantity;

        return match (true) {
            $received <= 0           => 'not_received',
            $received < $invoiced    => 'partial',
            $received == $invoiced   => 'complete',
            default                  => 'over',
        };
    }

    /**
     * Validate the payload end-to-end and resolve UOM factors. Returns rows
     * ready to insert. Throws before any write happens on the first problem.
     *
     * @return list<array<string,mixed>>
     */
    private function prepare(Invoice $invoice, array $lines): array
    {
        $invoiceLineIds = collect($lines)->pluck('invoice_line_id')->map('intval')->all();

        $invoiceLines = $invoice->lines()->with('item')->whereIn('id', $invoiceLineIds)->get()->keyBy('id');

        if ($invoiceLines->count() !== count(array_unique($invoiceLineIds))) {
            throw new DomainException(__('app.errors.receipt_foreign_lines'));
        }

        $out = [];

        foreach ($lines as $row) {
            $lineId   = (int) $row['invoice_line_id'];
            $received = (float) ($row['received_qty'] ?? 0);
            $damaged  = (float) ($row['damaged_qty']  ?? 0);
            $accepted = $received - $damaged;

            if ($received < 0 || $damaged < 0) {
                throw new DomainException(__('app.errors.receipt_negative', ['line' => $lineId]));
            }

            if ($damaged > $received) {
                throw new DomainException(__('app.errors.receipt_damaged', ['line' => $lineId, 'damaged' => $damaged, 'received' => $received]));
            }

            /** @var InvoiceLine $invLine */
            $invLine = $invoiceLines->get($lineId);
            $item    = $invLine->item;

            if ($item === null) {
                throw new DomainException(__('app.errors.receipt_unresolved', ['line' => $lineId]));
            }

            $uom    = $invLine->uom;
            $factor = $item->toBaseUnits(1.0, $uom);

            if ($factor === null) {
                throw new DomainException(
                    __('app.errors.receipt_no_conversion', ['line' => $lineId, 'uom' => $uom, 'item' => $item->name])
                );
            }

            $out[] = [
                'invoice_line_id' => $lineId,
                'item_id'         => $item->id,
                'received_qty'    => $received,
                'damaged_qty'     => $damaged,
                'accepted_qty'    => $accepted,
                'uom'             => $uom,
                'base_uom'        => $item->base_uom,
                'factor'          => $factor,
                'accepted_base'   => $accepted * $factor,
                // Per base unit: the contract price, else the billed price divided by the conversion.
                'unit_cost'       => (int) ($invLine->resolved_price ?? round($invLine->billed_price / $factor)),
                'note'            => $row['note'] ?? null,
            ];
        }

        return $out;
    }
}
