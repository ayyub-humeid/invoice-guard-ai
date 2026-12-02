<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Exceptions\OverReceiptException;
use App\Models\GoodsReceived;
use App\Models\GoodsReceivedLine;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ReceivingService — Session 11
 *
 * The ONLY path that posts to stock_movements. A receipt is one goods_received
 * header plus one goods_received_line per invoice line delivered. Accepted
 * base units are posted to stock. Damaged units are recorded on the receipt but
 * never enter stock.
 *
 * Quantities are entered as whole units of the invoice line (60 carton) plus
 * loose base units (7 bottle), so the base quantity is exact.
 *
 * Safeguards, because the ledger is append-only:
 *   - only lines with a confirmed item can be received
 *   - a form submitted twice posts once (idempotency key)
 *   - receiving more than invoiced needs explicit confirmation
 *
 * All or nothing: if any line is refused the whole receipt is refused — we do
 * not guess, and we do not post partially (CLAUDE.md rule 8).
 */
class ReceivingService
{
    /** Line statuses whose item is confirmed and whose goods may enter stock. */
    private const RECEIVABLE = [
        LineStatus::Matched,
        LineStatus::PriceMismatch,
        LineStatus::NoContract,
        LineStatus::Approved,
    ];

    /** Half of the smallest quantity the ledger can store. */
    private const TOLERANCE = 0.00005;

    /**
     * @param  array<int,array{invoice_line_id:int, received_qty:float|int, received_loose?:float|int|null, damaged_qty?:float|int|null, damaged_loose?:float|int|null, note?:?string}>  $lines
     * @param  string|null  $idempotencyKey  repeating a key returns the first receipt and posts nothing
     * @throws OverReceiptException when more than invoiced is received without confirmation
     * @throws DomainException on a bad payload (unknown line, unconfirmed item, missing factor, …)
     */
    public function receive(
        Invoice $invoice,
        User $actor,
        array $lines,
        ?Carbon $receivedAt = null,
        ?string $note = null,
        ?string $idempotencyKey = null,
        bool $confirmOver = false,
    ): GoodsReceived {
        if (empty($lines)) {
            throw new DomainException(__('app.errors.receipt_empty'));
        }

        $lineIds = array_map(fn(array $row) => (int) $row['invoice_line_id'], $lines);
        // avoid duplicates in the payload, which would be a programming error on the client side.
        //  The DB-level unique constraint is a safety net,
        //  but we want to catch it before any write happens.
        if (count($lineIds) !== count(array_unique($lineIds))) {
            throw new DomainException(__('app.errors.receipt_duplicate_line'));
        }

        return DB::transaction(function () use ($invoice, $actor, $lines, $lineIds, $receivedAt, $note, $idempotencyKey, $confirmOver): GoodsReceived {
            // Lines first, then the invoice: the same order line decisions lock in.
            $invoiceLines = $invoice->lines()->whereIn('id', $lineIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $invoice->newQuery()->whereKey($invoice->getKey())->lockForUpdate()->first();

            if ($idempotencyKey !== null) {
                $existing = GoodsReceived::where('idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    if ((int) $existing->invoice_id !== (int) $invoice->getKey()) {
                        throw new DomainException(__('app.errors.receipt_key_reused'));
                    }

                    return $existing;
                }
            }

            if ($invoiceLines->count() !== count($lineIds)) {
                throw new DomainException(__('app.errors.receipt_foreign_lines'));
            }

            $invoiceLines->load('item');

            // Validate and resolve everything before writing anything.
            $prepared = $this->prepare($invoiceLines, $lines);

            if (! $confirmOver) {
                $this->guardOverReceipt($prepared);
            }

            $grn = GoodsReceived::create([
                'invoice_id'      => $invoice->id,
                'vendor_id'       => $invoice->vendor_id,
                'received_at'     => $receivedAt ?? now(),
                'received_by'     => $actor->id,
                'note'            => $note,
                'idempotency_key' => $idempotencyKey,
                'created_at'      => now(),
            ]);

            $perLine = [];

            foreach ($prepared as $row) {
                $grnLine = $grn->lines()->create([
                    'invoice_line_id' => $row['invoice_line_id'],
                    'item_id'         => $row['item_id'],
                    'received_qty'    => $row['received_qty'],
                    'received_loose'  => $row['received_loose'],
                    'damaged_qty'     => $row['damaged_qty'],
                    'damaged_loose'   => $row['damaged_loose'],
                    'accepted_qty'    => $row['accepted_qty'],
                    'uom'             => $row['uom'],
                    'factor'          => $row['factor'],
                    'received_base'   => $row['received_base'],
                    'accepted_base'   => $row['accepted_base'],
                    'note'            => $row['note'],
                    'created_at'      => now(),
                ]);

                if ($row['accepted_base'] > 0) {
                    try {
                        StockMovement::create([
                            'item_id'      => $row['item_id'],
                            'qty_delta'    => $row['accepted_base'],
                            'uom'          => $row['base_uom'],
                            'source_type'  => 'grn_line',
                            'source_id'    => $grnLine->id,
                            'unit_cost'    => $row['unit_cost'],
                            'total_cost'   => $row['total_cost'],
                            'movement_uom' => $row['movement_uom'],
                            'movement_qty' => $row['movement_qty'],
                            'occurred_at'  => $receivedAt ?? now(),
                            'created_by'   => $actor->id,
                            'created_at'   => now(),
                        ]);
                    } catch (UniqueConstraintViolationException) {
                        // Already posted; idempotent no-op. Shouldn't happen on a
                        // fresh grnLine but stays here as the belt-and-braces catch
                        // for the DB-level safety net.
                    }
                }

                $perLine[] = [
                    'invoice_line_id' => $row['invoice_line_id'],
                    'received_qty'    => $row['received_qty'],
                    'received_loose'  => $row['received_loose'],
                    'damaged_qty'     => $row['damaged_qty'],
                    'damaged_loose'   => $row['damaged_loose'],
                    'accepted_base'   => $row['accepted_base'],
                ];
            }

            $invoice->events()->create([
                'actor_id'    => $actor->id,
                'event_type'  => 'goods_received_posted',
                'from_status' => $invoice->status->value,
                'to_status'   => $invoice->status->value,
                'metadata'    => ['grn_id' => $grn->id, 'over_confirmed' => $confirmOver, 'lines' => $perLine],
                'created_at'  => now(),
            ]);

            return $grn;
        });
    }

    /**
     * Every line as the receiving screen needs it, including why a line cannot
     * be received. The same rules are enforced again when the receipt posts.
     *
     * @return Collection<int,array<string,mixed>>
     */
    public function formLines(Invoice $invoice): Collection
    {
        $lines = $invoice->lines()->with('item')->orderBy('id')->get();

        $received = GoodsReceivedLine::whereIn('invoice_line_id', $lines->modelKeys())
            ->groupBy('invoice_line_id')
            ->selectRaw('invoice_line_id, SUM(received_base) AS received')
            ->pluck('received', 'invoice_line_id');

        return $lines->map(function (InvoiceLine $line) use ($received): array {
            $item   = $line->item;
            $factor = $item?->toBaseUnits(1.0, (string) $line->uom);

            return [
                'id'               => $line->id,
                'raw_item_text'    => $line->raw_item_text,
                'item_name'        => $item?->name,
                'uom'              => $line->uom,
                'base_uom'         => $item?->base_uom,
                'conversions'      => $item?->uom_conversions,
                'stock_uom'        => $item?->stock_uom,
                'factor'           => $factor,
                'invoiced_qty'     => (float) $line->quantity,
                'invoiced_base'    => $factor === null ? null : round((float) $line->quantity * $factor, 4),
                'received_base'    => (float) ($received[$line->id] ?? 0),
                'receiving_status' => $this->lineReceivingStatus($line),
                'blocked'          => match (true) {
                    $item === null                                    => 'unresolved',
                    ! in_array($line->status, self::RECEIVABLE, true) => 'status',
                    $factor === null                                  => 'no_conversion',
                    default                                           => null,
                },
            ];
        });
    }

    /** Whether any line has a confirmed item in a status that may be received. */
    public function hasReceivableLines(Invoice $invoice): bool
    {
        return $invoice->lines()
            ->whereNotNull('item_id')
            ->whereIn('status', array_map(fn (LineStatus $status) => $status->value, self::RECEIVABLE))
            ->exists();
    }

    /**
     * Derived per-line receiving status. There is no stored column.
     * Compared in base units, so loose units count exactly.
     *
     * @return 'not_received'|'partial'|'complete'|'over'
     */
    public function lineReceivingStatus(InvoiceLine $line): string
    {
        $received = (float) GoodsReceivedLine::where('invoice_line_id', $line->id)
            ->sum('received_base');

        if ($received <= 0) {
            return 'not_received';
        }

        $factor   = $line->item?->toBaseUnits(1.0, (string) $line->uom) ?? 1.0;
        $invoiced = (float) $line->quantity * $factor;

        return match (true) {
            abs($received - $invoiced) < self::TOLERANCE => 'complete',
            $received < $invoiced                        => 'partial',
            default                                      => 'over',
        };
    }

    /**
     * Validate the payload end-to-end and resolve UOM factors. Returns rows
     * ready to insert. Throws before any write happens on the first problem.
     *
     * @param  Collection<int,InvoiceLine>  $invoiceLines  keyed by id
     * @return list<array<string,mixed>>
     */
    private function prepare(Collection $invoiceLines, array $lines): array
    {
        $out = [];

        foreach ($lines as $row) {
            $lineId = (int) $row['invoice_line_id'];

            $received      = (float) ($row['received_qty'] ?? 0);
            $receivedLoose = (float) ($row['received_loose'] ?? 0);
            $damaged       = (float) ($row['damaged_qty'] ?? 0);
            $damagedLoose  = (float) ($row['damaged_loose'] ?? 0);

            if (min($received, $receivedLoose, $damaged, $damagedLoose) < 0) {
                throw new DomainException(__('app.errors.receipt_negative', ['line' => $lineId]));
            }

            /** @var InvoiceLine $invLine */
            $invLine = $invoiceLines->get($lineId);
            $item    = $invLine->item;

            if ($item === null) {
                throw new DomainException(__('app.errors.receipt_unresolved', ['line' => $lineId]));
            }

            if (! in_array($invLine->status, self::RECEIVABLE, true)) {
                throw new DomainException(__('app.errors.receipt_status', [
                    'line'   => $lineId,
                    'status' => __("app.review.line_status_labels.{$invLine->status->value}"),
                ]));
            }

            $receivingUom   = $row['receiving_uom'] ?? $invLine->uom;
            $receivingFactor = $item->toBaseUnits(1.0, (string) $receivingUom);

            if ($receivingFactor === null) {
                throw new DomainException(
                    __('app.errors.receipt_no_conversion', ['line' => $lineId, 'uom' => $receivingUom, 'item' => $item->name])
                );
            }

            $invoiceFactor = $item->toBaseUnits(1.0, (string) $invLine->uom);

            if ($invoiceFactor === null) {
                throw new DomainException(
                    __('app.errors.receipt_no_conversion', ['line' => $lineId, 'uom' => $invLine->uom, 'item' => $item->name])
                );
            }

            if ($receivingFactor > 1 && (floor($received) !== $received || floor($damaged) !== $damaged)) {
                throw new DomainException(__('app.errors.receipt_whole_units', ['line' => $lineId]));
            }

            $receivedBase = round($received * $receivingFactor + $receivedLoose, 4);
            $damagedBase  = round($damaged * $receivingFactor + $damagedLoose, 4);

            if ($damagedBase - $receivedBase > self::TOLERANCE) {
                throw new DomainException(__('app.errors.receipt_damaged', [
                    'line'     => $lineId,
                    'damaged'  => $damagedBase,
                    'received' => $receivedBase,
                ]));
            }

            $acceptedBase = round($receivedBase - $damagedBase, 4);

            $out[] = [
                'invoice_line_id' => $lineId,
                'item_id'         => $item->id,
                'received_qty'    => $received,
                'received_loose'  => $receivedLoose,
                'damaged_qty'     => $damaged,
                'damaged_loose'   => $damagedLoose,
                'accepted_qty'    => round($acceptedBase / $receivingFactor, 4),
                'uom'             => $receivingUom,
                'base_uom'        => $item->base_uom,
                'factor'          => $receivingFactor,
                'received_base'   => $receivedBase,
                'accepted_base'   => $acceptedBase,
                'invoiced_base'   => round((float) $invLine->quantity * $invoiceFactor, 4),
                'total_cost'      => (int) round($invLine->billed_price * $acceptedBase / $invoiceFactor),
                'unit_cost'       => (int) round($invLine->billed_price / $invoiceFactor),
                'movement_uom'    => $receivingUom,
                'movement_qty'    => $received,
                'note'            => $row['note'] ?? null,
            ];
        }

        if (array_sum(array_column($out, 'received_base')) <= 0) {
            throw new DomainException(__('app.errors.receipt_empty'));
        }

        return $out;
    }

    /** @param list<array<string,mixed>> $prepared */
    private function guardOverReceipt(array $prepared): void
    {
        $before = GoodsReceivedLine::whereIn('invoice_line_id', array_column($prepared, 'invoice_line_id'))
            ->groupBy('invoice_line_id')
            ->selectRaw('invoice_line_id, SUM(received_base) AS received')
            ->pluck('received', 'invoice_line_id');

        foreach ($prepared as $row) {
            $total = (float) ($before[$row['invoice_line_id']] ?? 0) + $row['received_base'];

            if ($row['received_base'] > 0 && $total - $row['invoiced_base'] > self::TOLERANCE) {
                throw new OverReceiptException(__('app.errors.receipt_over', [
                    'line'     => $row['invoice_line_id'],
                    'total'    => round($total, 4),
                    'invoiced' => $row['invoiced_base'],
                    'uom'      => __("app.uom.{$row['base_uom']}"),
                ]));
            }
        }
    }
}
