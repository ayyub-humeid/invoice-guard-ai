<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
use App\Models\VendorItemAlias;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ItemMatchingService — the CLOSED-loop item matching core (Session 8).
 *
 * For one invoice line it:
 *   1. Resolves `raw_item_text` to a catalog Item via, in order:
 *        a. an exact vendor_item_alias  (deterministic, learned)
 *        b. an exact catalog name       (case-insensitive)
 *        c. pg_trgm fuzzy name similarity
 *        d. pgvector semantic similarity on items.embedding
 *   2. Converts the billed quantity to the item's base UOM (CLAUDE.md rule 5).
 *   3. Resolves the agreed price valid on the INVOICE DATE (rule 4) via
 *      ContractPriceResolver.
 *   4. Compares billed vs expected and sets the line status:
 *        matched | price_mismatch | uom_mismatch | not_found | no_contract
 *      with mismatch_reason, expected_price and variance_amount.
 *   5. On a confident non-alias match, writes back a vendor_item_alias so the
 *      next invoice from that vendor resolves instantly (the "closed loop").
 *
 * Per CLAUDE.md:
 *   - Rule 3: status lives on the LINE. The invoice status is derived elsewhere
 *             (ItemMatchingJob) — this service never touches invoice status.
 *   - Rule 9: all business logic lives here, not in controllers/jobs.
 *
 * Money is always integer minor units. `variance_amount` follows the codebase
 * convention: NEGATIVE = overcharge (billed more than agreed).
 */
class ItemMatchingService
{
    public function __construct(
        private readonly ContractPriceResolver $priceResolver,
        private readonly ItemEmbeddingService $embeddings,
    ) {}

    /**
     * Match every still-pending line on the invoice.
     */
    public function matchInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing('vendor');

        $invoice->lines()
            ->where('status', LineStatus::Pending)
            ->get()
            ->each(fn (InvoiceLine $line) => $this->matchLine($line->setRelation('invoice', $invoice)));
    }

    /**
     * Resolve + price-validate a single line. Mutates and persists the line.
     */
    public function matchLine(InvoiceLine $line): InvoiceLine
    {
        $invoice = $line->invoice;
        $vendorId = $invoice->vendor_id;
        $raw = trim((string) $line->raw_item_text);

        // ── Stage 1: resolve the catalog item ───────────────────────────────
        $match = $this->resolveItem($vendorId, $raw);

        if ($match['item'] === null) {
            return $this->finalise($line, [
                'item_id'         => null,
                'status'          => LineStatus::NotFound,
                'mismatch_reason' => $raw === ''
                    ? 'Line has no item text to match'
                    : "No catalog item matched \"{$raw}\"",
                'expected_price'  => null,
                'variance_amount' => null,
            ]);
        }

        /** @var Item $item */
        $item = $match['item'];
        $line->item_id = $item->id;

        // Closed loop: remember this identification for next time. Done as soon
        // as the item is known — a downstream price problem doesn't make the
        // item wrong.
        if ($vendorId && $match['method'] !== 'alias'
            && $match['confidence'] >= (float) config('matching.alias_autocreate_confidence')) {
            $this->rememberAlias($vendorId, $raw, $item->id, $match['confidence']);
        }

        // ── Stage 2: UOM conversion (rule 5) ────────────────────────────────
        $qtyBase = $item->toBaseUnits((float) $line->quantity, (string) $line->uom);

        if ($qtyBase === null) {
            return $this->finalise($line, [
                'status'          => LineStatus::UomMismatch,
                'mismatch_reason' => "No conversion from \"{$line->uom}\" to base unit \"{$item->base_uom}\" for item \"{$item->name}\"",
                'expected_price'  => null,
                'variance_amount' => null,
            ]);
        }

        // ── Stage 3: agreed price valid on the invoice date (rule 4) ────────
        if ($vendorId === null) {
            return $this->finalise($line, [
                'status'          => LineStatus::NoContract,
                'mismatch_reason' => 'Invoice has no vendor — cannot resolve a contract price',
                'expected_price'  => null,
                'variance_amount' => null,
            ]);
        }

        if ($invoice->invoice_date === null) {
            return $this->finalise($line, [
                'status'          => LineStatus::NoContract,
                'mismatch_reason' => 'Invoice date is unknown — cannot resolve a contract price',
                'expected_price'  => null,
                'variance_amount' => null,
            ]);
        }

        $expectedUnit = $this->priceResolver->resolve(
            $vendorId,
            $item->id,
            $invoice->invoice_date->copy()->utc(),
            $qtyBase,
        );

        if ($expectedUnit === null) {
            return $this->finalise($line, [
                'status'          => LineStatus::NoContract,
                'mismatch_reason' => "No contract price for \"{$item->name}\" on {$invoice->invoice_date->toDateString()}",
                'expected_price'  => null,
                'variance_amount' => null,
            ]);
        }

        // ── Stage 4: compare billed vs expected ────────────────────────────
        $expectedLineTotal = (int) round($qtyBase * $expectedUnit);
        $actualLineTotal   = (int) $line->line_total;
        $variance          = $expectedLineTotal - $actualLineTotal; // < 0 = overcharge

        $tolerance = max(
            (int) config('matching.price_tolerance_floor'),
            (int) ceil($expectedLineTotal * (int) config('matching.price_tolerance_bp') / 10_000),
        );

        if (abs($variance) <= $tolerance) {
            return $this->finalise($line, [
                'status'          => LineStatus::Matched,
                'mismatch_reason' => null,
                'expected_price'  => $expectedUnit,
                'variance_amount' => $variance,
            ]);
        }

        $reason = $variance < 0
            ? "Overcharge: billed {$actualLineTotal} vs expected {$expectedLineTotal} minor units (" . abs($variance) . ' over)'
            : "Undercharge: billed {$actualLineTotal} vs expected {$expectedLineTotal} minor units ({$variance} under)";

        return $this->finalise($line, [
            'status'          => LineStatus::PriceMismatch,
            'mismatch_reason' => $reason,
            'expected_price'  => $expectedUnit,
            'variance_amount' => $variance,
        ]);
    }

    /**
     * Attempt to resolve raw invoice text to a catalog Item.
     *
     * @return array{item: ?Item, confidence: float, method: string}
     */
    private function resolveItem(?int $vendorId, string $raw): array
    {
        if ($raw === '') {
            return ['item' => null, 'confidence' => 0.0, 'method' => 'none'];
        }

        $normalized = mb_strtolower($raw);

        // (a) exact vendor alias — deterministic, previously learned.
        if ($vendorId) {
            $alias = VendorItemAlias::query()
                ->with('item')
                ->where('vendor_id', $vendorId)
                ->whereRaw('lower(raw_text) = ?', [$normalized])
                ->first();

            if ($alias?->item) {
                return ['item' => $alias->item, 'confidence' => (float) $alias->confidence, 'method' => 'alias'];
            }
        }

        // (b) exact catalog name (case-insensitive).
        $exact = Item::query()->whereRaw('lower(name) = ?', [$normalized])->first();
        if ($exact) {
            return ['item' => $exact, 'confidence' => 1.0, 'method' => 'exact_name'];
        }

        $candidates = [];

        // (c) pg_trgm fuzzy name similarity.
        $trgm = Item::query()
            ->select('items.*')
            ->selectRaw('similarity(name, ?) as sim', [$raw])
            ->whereRaw('name % ?', [$raw])
            ->orderByDesc('sim')
            ->first();

        if ($trgm && (float) $trgm->sim >= (float) config('matching.trgm_threshold')) {
            $candidates[] = ['item' => $trgm, 'confidence' => (float) $trgm->sim, 'method' => 'trgm'];
        }

        // (d) pgvector semantic similarity — only worth an embeddings API call
        // if the catalog actually has vectors to compare against.
        if (Item::query()->whereNotNull('embedding')->exists()) {
            try {
                $literal = $this->embeddings->toVectorLiteral($this->embeddings->embed($raw));

                $vec = Item::query()
                    ->select('items.*')
                    ->selectRaw('1 - (embedding <=> ?::vector) as score', [$literal])
                    ->whereNotNull('embedding')
                    ->orderByRaw('embedding <=> ?::vector', [$literal])
                    ->first();

                if ($vec && (float) $vec->score >= (float) config('matching.vector_threshold')) {
                    $candidates[] = ['item' => $vec, 'confidence' => (float) $vec->score, 'method' => 'vector'];
                }
            } catch (Throwable $e) {
                Log::warning('ItemMatchingService: vector search skipped', ['error' => $e->getMessage()]);
            }
        }

        if ($candidates === []) {
            return ['item' => null, 'confidence' => 0.0, 'method' => 'none'];
        }

        usort($candidates, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);

        return $candidates[0];
    }

    /**
     * Persist a learned vendor→item mapping. Never overwrites a human-confirmed
     * alias (confidence is only ever raised toward 1.0 by the review centre).
     */
    private function rememberAlias(int $vendorId, string $raw, int $itemId, float $confidence): void
    {
        VendorItemAlias::firstOrCreate(
            ['vendor_id' => $vendorId, 'raw_text' => $raw],
            ['item_id' => $itemId, 'confidence' => round($confidence, 4)],
        );
    }

    /**
     * Apply the resolved attributes to the line and save.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function finalise(InvoiceLine $line, array $attributes): InvoiceLine
    {
        $line->fill($attributes);
        $line->save();

        return $line;
    }
}
