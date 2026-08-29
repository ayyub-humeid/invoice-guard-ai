<?php

namespace App\Services;

use App\Enums\LineStatus;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Vendor;
use App\Models\VendorItemAlias;
use App\Services\Matching\MatchResult;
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
 * confirmMatch() closes the loop: a human confirmation in the Review Center
 * (Session 12) writes a vendor_item_aliases row, so the same vendor + text
 * becomes an instant Step 1 hit next time.
 *
 * Per CLAUDE.md rule 9 all matching logic lives here, not in the job/controller.
 */
class ItemMatchingService
{
    /** Below this trigram/cosine score there is no candidate worth a human's time. */
    private const FLOOR = 0.50;

    /** At or above this score the match is trusted without human review. */
    private const AUTO_ACCEPT = 0.85;

    /** Human-confirmed aliases: trusted, but flagged as not machine-certain. */
    private const HUMAN_CONFIRMED_CONFIDENCE = 0.95;

    public function __construct(
        private readonly EmbeddingService $embeddings,
    ) {}

    /**
     * Resolve (and persist) the invoice's vendor from the AI extraction payload.
     *
     * Step 1 aliases are PER VENDOR, so matching needs one. The extractor only
     * captures vendor_name / vendor_tax_number as free text — here that is mapped
     * to a vendors row (tax number first, then name), creating one if needed.
     * Returns null only when the invoice carries no vendor info at all.
     */
    public function resolveVendor(Invoice $invoice): ?Vendor
    {
        if ($invoice->vendor_id !== null) {
            return $invoice->vendor;
        }

        $raw  = $invoice->raw_ai_response ?? [];
        $tax  = trim((string) ($raw['vendor_tax_number'] ?? ''));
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

        // ── Step 1: exact alias — verbatim text, scoped to the vendor ─────────────
        if ($vendorId !== null && trim($rawText) !== '') {
            $aliasItemId = VendorItemAlias::query()
                ->where('vendor_id', $vendorId)
                ->where('raw_text', $rawText)
                ->value('item_id');

            if ($aliasItemId !== null) {
                return MatchResult::matched((int) $aliasItemId, 1.0, 'alias');
            }
        }

        // ── Step 2: fuzzy trigram similarity on items.name ───────────────────────
        $fuzzy = $this->fuzzyCandidate($rawText);

        if ($fuzzy !== null && $fuzzy->sim >= self::AUTO_ACCEPT) {
            return MatchResult::matched((int) $fuzzy->id, (float) $fuzzy->sim, 'fuzzy');
        }

        // ── Step 3: semantic nearest neighbour on items.embedding ────────────────
        $embedding = $this->embeddingCandidate($rawText);

        if ($embedding !== null && $embedding->sim >= self::AUTO_ACCEPT) {
            return MatchResult::matched((int) $embedding->id, (float) $embedding->sim, 'embedding');
        }

        // ── Gate: best near-miss from Step 2 / Step 3 ───────────────────────────
        $best = $this->bestOf($fuzzy, $embedding);

        if ($best !== null && $best->sim > self::FLOOR) {
            return MatchResult::review((int) $best->id, (float) $best->sim, $best->method);
        }

        return MatchResult::unknown($best->sim ?? 0.0);
    }

    /**
     * Match the line and persist the result to status / item_id / mismatch_reason.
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

        $line->update([
            'item_id'         => $itemId,
            'status'          => $status,
            'mismatch_reason' => $reason,
        ]);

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
     * Writes a per-vendor alias so the same vendor + raw_text is an instant Step 1
     * hit on future invoices, then marks the line matched. Called from the Review
     * Center (Session 12).
     */
    public function confirmMatch(InvoiceLine $line, int $confirmedItemId): void
    {
        DB::transaction(function () use ($line, $confirmedItemId): void {
            $vendorId = $line->invoice->vendor_id;

            if ($vendorId !== null && trim($line->raw_item_text) !== '') {
                VendorItemAlias::updateOrCreate(
                    ['vendor_id' => $vendorId, 'raw_text' => $line->raw_item_text],
                    ['item_id' => $confirmedItemId, 'confidence' => self::HUMAN_CONFIRMED_CONFIDENCE],
                );
            }

            $line->update([
                'item_id'         => $confirmedItemId,
                'status'          => LineStatus::Matched,
                'mismatch_reason' => null,
            ]);
        });

        Log::channel('invoices')->info("ItemMatchingService: line #{$line->id} match confirmed by human", [
            'invoice_id' => $line->invoice_id,
            'line_id'    => $line->id,
            'item_id'    => $confirmedItemId,
        ]);
    }

    /**
     * Highest-similarity item whose trigram similarity to $rawText clears the floor.
     * FLOOR is an internal constant (not user input) so it is inlined into the SQL
     * to keep the comparison a real-vs-real one.
     */
    private function fuzzyCandidate(string $rawText): ?object
    {
        if (trim($rawText) === '') {
            return null;
        }

        $row = DB::selectOne(
            'SELECT id, similarity(name, ?) AS sim
               FROM items
              WHERE similarity(name, ?) > ' . self::FLOOR . '
           ORDER BY sim DESC
              LIMIT 1',
            [$rawText, $rawText],
        );

        return $row === null
            ? null
            : (object) ['id' => $row->id, 'sim' => (float) $row->sim, 'method' => 'fuzzy'];
    }

    /**
     * Nearest item by cosine distance on the semantic embedding of $rawText.
     * Degrades to null (not an error) when the embedding provider is unavailable
     * or no item has been embedded yet.
     */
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
              WHERE embedding IS NOT NULL
           ORDER BY embedding <=> ?::vector
              LIMIT 1',
            [$literal, $literal],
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
