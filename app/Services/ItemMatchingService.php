<?php

namespace App\Services;

use App\Helpers\TextHelper;
use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Vendor;
use App\Models\VendorItemAlias;
use App\Services\Matching\MatchResult;
use App\Tenancy\CompanyContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ItemMatchingService — Session 8 (CLOSED-loop item matching)
 *
 * Resolves each invoice line's raw_item_text to a catalog item via a 3-step cascade:
 *
 *   Step 1  EXACT ALIAS   vendor_item_aliases(vendor_id, raw_text)   → confidence 1.00
 *   Step 2  FUZZY (trgm)  similarity(items.name, raw_text)           → accept >= 0.85
 *   Step 3  SEMANTIC      1 - (items.embedding <=> query_embedding)  → accept >= 0.85
 *
 * Confidence gate — never auto-accept a guess:
 *   >= 0.85       → matched
 *   0.50 – 0.85   → review_needed (candidate item kept for the Review Center)
 *   < 0.50        → not_found
 *
 * confirmMatch() closes the loop: a human confirmation writes a vendor_item_aliases
 * row AND re-runs price validation. The resulting line status is decided by the
 * price check — not by confirmMatch itself.
 *
 * Per CLAUDE.md rule 9 all matching logic lives here, not in the job/controller.
 */
class ItemMatchingService
{
    /** Below this trigram/cosine score there is no candidate worth a human's time. */
    private const FLOOR = 0.50;

    /** At or above this score the match is trusted without human review. */
    private const AUTO_ACCEPT = 0.85;

    /** Score given to a catalog name found whole inside the invoice text: review, not auto-accept. */
    private const CONTAINED_CONFIDENCE = 0.80;

    /** Human-confirmed aliases: trusted, but flagged as not machine-certain. */
    private const HUMAN_CONFIRMED_CONFIDENCE = 0.95;

    public function __construct(
        private readonly EmbeddingService $embeddings,
        private readonly PriceValidationService $prices,
    ) {}

    /**
     * Resolve (and persist) the invoice's vendor from the AI extraction payload.
     */
    public function resolveVendor(Invoice $invoice): ?Vendor
    {
        if ($invoice->vendor_id !== null) {
            return $invoice->vendor;
        }

        $raw  = $invoice->raw_ai_response ?? [];
        $tax  = TextHelper::identifier((string) ($raw['vendor_tax_number'] ?? '')) ?? '';
        $name = trim((string) ($raw['vendor_name'] ?? ''));

        $vendor = match (true) {
            $tax !== ''  => Vendor::firstOrCreate(
                ['tax_number' => $tax],
                ['name' => $name !== '' ? $name : 'Unknown vendor'],
            ),
            $name !== '' => Vendor::firstOrCreate(['name' => $name]),
            default      => null,
        };

        if ($vendor === null) {
            Log::channel('invoices')->warning(
                "ItemMatchingService: no vendor info on invoice #{$invoice->id}; Step 1 alias lookup will be skipped."
            );

            return null;
        }

        $wasCreated = $vendor->wasRecentlyCreated;

        $invoice->update(['vendor_id' => $vendor->id]);

        $invoice->events()->create([
            'actor_id'    => null,
            'event_type'  => 'vendor_resolved',
            'from_status' => $invoice->status->value,
            'to_status'   => $invoice->status->value,
            'metadata'    => [
                'vendor_id'   => $vendor->id,
                'matched_by'  => $tax !== '' ? 'tax_number' : 'name',
                'was_created' => $wasCreated,
            ],
            'created_at'  => now(),
        ]);

        return $vendor;
    }

    /**
     * Run the 3-step cascade for one line. Pure read — no writes. See applyToLine().
     */
    public function matchLine(InvoiceLine $line): MatchResult
    {
        $rawText  = $line->raw_item_text;
        $vendorId = $line->invoice->vendor_id;

        // Step 1: exact alias scoped to the vendor.
        if ($vendorId !== null && trim($rawText) !== '') {
            $aliasItemId = VendorItemAlias::query()
                ->where('vendor_id', $vendorId)
                ->where('raw_text', $rawText)
                ->value('item_id');

            if ($aliasItemId !== null) {
                return MatchResult::matched((int) $aliasItemId, 1.0, 'alias');
            }
        }

        // Step 2: fuzzy trigram similarity on items.name.
        $fuzzy = $this->fuzzyCandidate($rawText);
        if ($fuzzy !== null && $fuzzy->sim >= self::AUTO_ACCEPT) {
            return MatchResult::matched((int) $fuzzy->id, (float) $fuzzy->sim, 'fuzzy');
        }

        // Step 3: semantic nearest neighbour on items.embedding.
        $embedding = $this->embeddingCandidate($rawText);
        if ($embedding !== null && $embedding->sim >= self::AUTO_ACCEPT) {
            return MatchResult::matched((int) $embedding->id, (float) $embedding->sim, 'embedding');
        }

        // Step 4: the catalog name appears whole inside the invoice text
        // ("Olive Oil 1L - carton (12 bottles)"). Always human-reviewed, never auto-accepted.
        $best = $this->bestOf($this->bestOf($fuzzy, $embedding), $this->containedCandidate($rawText));
        if ($best !== null && $best->sim > self::FLOOR) {
            return MatchResult::review((int) $best->id, (float) $best->sim, $best->method);
        }

        return MatchResult::unknown($best->sim ?? 0.0);
    }

    /**
     * Match the line and persist the result through InvoiceLine::transitionTo()
     * so an invoice_events row is written for every outcome (CLAUDE.md rule 7).
     */
    public function applyToLine(InvoiceLine $line): MatchResult
    {
        $result = $this->matchLine($line);

        [$status, $itemId, $reason] = match ($result->outcome) {
            'matched' => [LineStatus::Matched, $result->itemId, null],
            'review'  => [LineStatus::ReviewNeeded, $result->itemId, sprintf(
                'Low-confidence %s match (%.2f) — needs human confirmation.',
                $result->method,
                $result->confidence,
            )],
            default   => [LineStatus::NotFound, null, sprintf(
                'No catalog item matched (best score %.2f).',
                $result->confidence,
            )],
        };

        $line->transitionTo(
            $status,
            metadata: [
                'stage'      => 'item_matching',
                'method'     => $result->method,
                'confidence' => round($result->confidence, 4),
            ],
            attributes: [
                'item_id'         => $itemId,
                'mismatch_reason' => $reason,
            ],
        );

        Log::channel('invoices')->info("ItemMatchingService: line #{$line->id} -> {$status->value}", [
            'invoice_id' => $line->invoice_id,
            'line_id'    => $line->id,
            'item_id'    => $itemId,
            'method'     => $result->method,
            'confidence' => round($result->confidence, 4),
        ]);

        return $result;
    }

    /**
     * Close the loop: a human confirmed this line maps to $confirmedItemId.
     *
     * Writes the per-vendor alias, records the `item_confirmed` event, then
     * re-runs the price check — which decides the line's final status
     * (matched, price_mismatch or no_contract). confirmMatch NEVER sets status
     * directly, so confirming an over-contract item lands in price_mismatch.
     *
     * @throws \DomainException if the line was already approved or rejected
     */
    public function confirmMatch(InvoiceLine $line, int $confirmedItemId, ?int $actorId = null): void
    {
        if ($line->status->isDecided()) {
            throw new \DomainException(__('app.errors.line_already', [
                'line'   => $line->id,
                'status' => __("app.review.line_status_labels.{$line->status->value}"),
            ]));
        }

        $actorId ??= auth()->id();

        DB::transaction(function () use ($line, $confirmedItemId, $actorId): void {
            $vendorId = $line->invoice->vendor_id;

            if ($vendorId !== null && trim($line->raw_item_text) !== '') {
                VendorItemAlias::updateOrCreate(
                    ['vendor_id' => $vendorId, 'raw_text' => $line->raw_item_text],
                    ['item_id' => $confirmedItemId, 'confidence' => self::HUMAN_CONFIRMED_CONFIDENCE],
                );
            }

            // Move the line into a priceable state. Pending here means
            // "item confirmed, price not yet checked"; the next transition is
            // written by the price check below.
            $line->transitionTo(
                LineStatus::Pending,
                actorId: $actorId,
                metadata: ['confidence' => self::HUMAN_CONFIRMED_CONFIDENCE],
                attributes: [
                    'item_id'         => $confirmedItemId,
                    'mismatch_reason' => null,
                    'resolved_price'  => null,
                    'price_uom'       => null,
                    'expected_price'  => null,
                    'variance_amount' => null,
                ],
                eventType: 'item_confirmed',
            );

            // Price check decides the final status; it also writes its own event.
            $this->prices->validate($line);
        });

        Log::channel('invoices')->info("ItemMatchingService: line #{$line->id} match confirmed by human", [
            'invoice_id' => $line->invoice_id,
            'line_id'    => $line->id,
            'item_id'    => $confirmedItemId,
        ]);
    }

    private function fuzzyCandidate(string $rawText): ?object
    {
        if (trim($rawText) === '') {
            return null;
        }

        $row = DB::selectOne(
            'SELECT id, similarity(name, ?) AS sim
               FROM items
              WHERE company_id = ?
                AND similarity(name, ?) > ' . self::FLOOR . '
           ORDER BY sim DESC
              LIMIT 1',
            [$rawText, CompanyContext::requireId(), $rawText],
        );

        return $row === null
            ? null
            : (object) ['id' => $row->id, 'sim' => (float) $row->sim, 'method' => 'fuzzy'];
    }

    private function containedCandidate(string $rawText): ?object
    {
        if (trim($rawText) === '') {
            return null;
        }

        // Longest name wins so "Olive Oil 1L" beats "Olive Oil" when both are contained.
        $row = DB::selectOne(
            'SELECT id
               FROM items
              WHERE company_id = ?
                AND char_length(name) >= 3
                AND word_similarity(name, ?) >= 0.999
           ORDER BY char_length(name) DESC
              LIMIT 1',
            [CompanyContext::requireId(), $rawText],
        );

        return $row === null
            ? null
            : (object) ['id' => $row->id, 'sim' => self::CONTAINED_CONFIDENCE, 'method' => 'contained'];
    }

    private function embeddingCandidate(string $rawText): ?object
    {
        if (trim($rawText) === '') {
            return null;
        }

        try {
            $literal = $this->embeddings->toVectorLiteral($this->embeddings->embed($rawText));
        } catch (Throwable $e) {
            Log::channel('invoices')->warning('ItemMatchingService: embedding lookup skipped', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $row = DB::selectOne(
            'SELECT id, 1 - (embedding <=> ?::vector) AS sim
               FROM items
              WHERE company_id = ?
                AND embedding IS NOT NULL
           ORDER BY embedding <=> ?::vector
              LIMIT 1',
            [$literal, CompanyContext::requireId(), $literal],
        );

        return $row === null
            ? null
            : (object) ['id' => $row->id, 'sim' => (float) $row->sim, 'method' => 'embedding'];
    }

    private function bestOf(?object $a, ?object $b): ?object
    {
        return match (true) {
            $a === null => $b,
            $b === null => $a,
            default     => $a->sim >= $b->sim ? $a : $b,
        };
    }
}
