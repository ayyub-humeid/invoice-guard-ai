<?php

namespace App\Models;

use App\Enums\LineStatus;
use App\Observers\InvoiceLineObserver;
use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[ObservedBy(InvoiceLineObserver::class)]
class InvoiceLine extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'raw_item_text',
        'item_id',
        'quantity',
        'uom',
        'billed_price',    // integer minor units, per billed unit as printed
        'line_total',      // integer minor units
        'status',
        'mismatch_reason',
        'expected_price',  // integer minor units, nullable — contract price per billed unit
        'resolved_price',  // integer minor units, nullable — contract price as agreed, per price_uom
        'price_uom',       // unit of resolved_price; null = the item's base unit
        // (billed_price - expected price) x quantity, for the whole line.
        //   > 0  vendor OVER-billed (overcharge — flag red in the Review Center)
        //   < 0  vendor under-billed
        'variance_amount',
        'confidence',
    ];

    protected $casts = [
        'quantity'        => 'decimal:4',
        'confidence'      => 'decimal:4',
        'billed_price'    => 'integer',
        'line_total'      => 'integer',
        'expected_price'  => 'integer',
        'resolved_price'  => 'integer',
        'variance_amount' => 'integer',
        'status'          => LineStatus::class,
    ];

    /**
     * Move the line to a status and append the audit row (CLAUDE.md rule 7).
     * Every line status change after creation must go through here.
     *
     * A same-status call is only audited when the match or price result changed,
     * so re-running a check does not duplicate events.
     *
     * @param  int|null  $actorId  null for system actions
     */
    public function transitionTo(
        LineStatus $to,
        ?int $actorId = null,
        array $metadata = [],
        array $attributes = [],
        ?string $eventType = null,
    ): self {
        DB::transaction(function () use ($to, $actorId, $metadata, $attributes, $eventType): void {
            $from = $this->status;

            $this->fill([...$attributes, 'status' => $to]);

            $changed = $eventType !== null
                || $from !== $to
                || $this->isDirty(['item_id', 'resolved_price', 'price_uom', 'variance_amount', 'mismatch_reason']);

            $this->save();

            if (! $changed) {
                return;
            }

            $this->invoice->events()->create([
                'actor_id'    => $actorId,
                'event_type'  => $eventType ?? $to->eventType(),
                'from_status' => $from->value,
                'to_status'   => $to->value,
                'metadata'    => [
                    'line_id' => $this->id,
                    'item_id' => $this->item_id,
                    ...$metadata,
                ],
                'created_at'  => now(),
            ]);
        });

        return $this;
    }

    /**
     * The invoice says only "carton" while the item has several carton sizes and
     * nobody has said which. A line with receipts keeps the size it was costed in.
     */
    public function hasAmbiguousUnit(): bool
    {
        $uom   = strtolower(trim((string) $this->uom));
        $sizes = $this->item?->sizesOf($uom) ?? [];

        if (count($sizes) < 2 || ! array_key_exists($uom, $sizes) || preg_match('/_\d+(p\d+)?$/', $uom)) {
            return false;
        }

        return ! GoodsReceivedLine::where('invoice_line_id', $this->id)->exists()
            && ! InvoiceEvent::query()
                ->where('invoice_id', $this->invoice_id)
                ->where('event_type', 'line_unit_confirmed')
                ->where('metadata->line_id', $this->id)
                ->where('metadata->item_id', $this->item_id)
                ->exists();
    }

    /**
     * Whether this line was put on hold before its item and unit were resolved.
     * Holding must not become a way to approve an unresolved line.
     */
    public function heldWhileUnresolved(): bool
    {
        if ($this->status !== LineStatus::Held) {
            return false;
        }

        $from = InvoiceEvent::query()
            ->where('invoice_id', $this->invoice_id)
            ->where('to_status', LineStatus::Held->value)
            ->where('metadata->line_id', $this->id)
            ->latest('id')
            ->value('from_status');

        return $from !== null && (LineStatus::tryFrom($from)?->isUnresolved() ?? false);
    }

    /**
     * The billed quantity converted to the item's base UOM (CLAUDE.md rule 5):
     * `quantity` is stored as printed, e.g. 60 cartons. Null while the item is
     * unknown or it has no conversion for this unit.
     */
    protected function quantityInBaseUom(): Attribute
    {
        return Attribute::get(
            fn (): ?float => $this->item?->toBaseUnits((float) $this->quantity, (string) $this->uom),
        );
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** Billed above the contract price. The dashboard total and its list share this. */
    public function scopeOvercharged(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('variance_amount', '>', 0);
    }
}
