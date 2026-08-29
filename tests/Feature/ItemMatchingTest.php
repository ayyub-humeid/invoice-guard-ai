<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\LineStatus;
use App\Jobs\ItemMatchingJob;
use App\Models\Contract;
use App\Models\ContractLine;
use App\Models\ContractLineTier;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
use App\Models\Vendor;
use App\Models\VendorItemAlias;
use App\Services\ItemMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Ai\Embeddings;
use Tests\TestCase;

/**
 * ItemMatchingTest — the CLOSED-loop item matching core (Session 8).
 *
 * Exercises ItemMatchingService + ItemMatchingJob end to end against Postgres
 * (pg_trgm + pgvector), covering: the three resolution strategies, UOM
 * conversion before price comparison, effective-dated contract pricing,
 * every terminal line status, invoice-status derivation, the audit trail,
 * and the alias write-back that closes the loop.
 */
class ItemMatchingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // ContractPriceResolver memoizes by vendor/item/date/qty; IDs restart at
        // 1 every test under RefreshDatabase, so a stale array-cache entry would
        // bleed across tests.
        Cache::flush();
    }

    // ── helpers ────────────────────────────────────────────────────────────

    private function item(array $attrs = []): Item
    {
        return Item::factory()->create($attrs + [
            'name'            => 'Generic Catalog Item',
            'base_uom'        => 'piece',
            'uom_conversions' => ['carton' => 24, 'box' => 12],
        ]);
    }

    /** Give $vendor a contract for $item, effective $from..$to, at $price per base UOM. */
    private function contractPrice(
        Vendor $vendor,
        Item $item,
        int $price,
        string $from = '2026-01-01',
        ?string $to = null,
        array $extraTiers = [],
    ): void {
        $contract = Contract::create([
            'vendor_id'       => $vendor->id,
            'contract_number' => 'CTR-' . uniqid('', true),
            'valid_from'      => $from,
            'valid_to'        => $to,
        ]);

        $line = ContractLine::create([
            'contract_id' => $contract->id,
            'item_id'     => $item->id,
        ]);

        ContractLineTier::create([
            'contract_line_id' => $line->id,
            'min_qty'          => 0,
            'agreed_price'     => $price,
        ]);

        foreach ($extraTiers as $minQty => $tierPrice) {
            ContractLineTier::create([
                'contract_line_id' => $line->id,
                'min_qty'          => $minQty,
                'agreed_price'     => $tierPrice,
            ]);
        }
    }

    private function invoice(Vendor $vendor, string $date = '2026-02-01'): Invoice
    {
        return Invoice::factory()->create([
            'vendor_id'      => $vendor->id,
            'invoice_date'   => $date,
            'status'         => InvoiceStatus::Extracted,
            'total_variance' => 0,
        ]);
    }

    private function line(Invoice $invoice, array $attrs): InvoiceLine
    {
        return $invoice->lines()->create($attrs + [
            'raw_item_text' => 'REQUIRED',
            'quantity'      => 10,
            'uom'           => 'piece',
            'billed_price'  => 500,
            'line_total'    => 5000,
            'confidence'    => 0.95,
            'status'        => LineStatus::Pending,
        ]);
    }

    private function runMatching(Invoice $invoice): Invoice
    {
        ItemMatchingJob::dispatchSync($invoice);

        return $invoice->fresh(['lines']);
    }

    // ── resolution strategies ─────────────────────────────────────────────

    public function test_matches_a_line_via_an_exact_vendor_alias(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Sunflower Oil 1L']);
        $this->contractPrice($vendor, $item, 500);

        VendorItemAlias::create([
            'vendor_id'  => $vendor->id,
            'raw_text'   => 'ZEIT 3AABAD SHAMS 1LT',   // nothing like the catalog name
            'item_id'    => $item->id,
            'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'zeit 3aabad shams 1lt']); // case-insensitive

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame($item->id, $line->item_id);
        $this->assertSame(LineStatus::Matched, $line->status);
    }

    public function test_matches_a_line_via_pg_trgm_fuzzy_name_similarity(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Extra Virgin Olive Oil 750ml']);
        $this->contractPrice($vendor, $item, 500);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'Extra Virgin Olive Oil 750 ml']); // one extra space

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame($item->id, $line->item_id);
        $this->assertSame(LineStatus::Matched, $line->status);
    }

    public function test_matches_a_line_via_pgvector_when_the_name_is_not_similar(): void
    {
        $target = array_fill(0, 1536, 0.0);
        $target[0] = 1.0;
        $orthogonal = array_fill(0, 1536, 0.0);
        $orthogonal[1] = 1.0;

        Embeddings::fake(fn () => [$target]);

        $vendor = Vendor::factory()->create();
        $wanted = Item::factory()->withEmbedding($target)->create([
            'name' => 'Xr7 Alpha Compound', 'base_uom' => 'piece', 'uom_conversions' => [],
        ]);
        Item::factory()->withEmbedding($orthogonal)->create([
            'name' => 'Qz9 Beta Mixture', 'base_uom' => 'piece', 'uom_conversions' => [],
        ]);
        $this->contractPrice($vendor, $wanted, 500);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'totally different phrasing on the invoice']);

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame($wanted->id, $line->item_id);
        $this->assertSame(LineStatus::Matched, $line->status);
    }

    public function test_an_unresolvable_line_is_marked_not_found(): void
    {
        $vendor = Vendor::factory()->create();
        $this->item(['name' => 'Basmati Rice 5kg']);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'zzzq unknowable widget 9000']);

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertNull($line->item_id);
        $this->assertSame(LineStatus::NotFound, $line->status);
        $this->assertNotNull($line->mismatch_reason);
    }

    // ── UOM handling (CLAUDE.md rule 5) ───────────────────────────────────

    public function test_a_line_whose_uom_cannot_be_converted_is_marked_uom_mismatch(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Table Salt', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]]);
        $this->contractPrice($vendor, $item, 500);

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'table salt', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'table salt', 'uom' => 'kg']); // kg unknown for this item

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame($item->id, $line->item_id, 'item is still identified');
        $this->assertSame(LineStatus::UomMismatch, $line->status);
        $this->assertNull($line->expected_price);
    }

    public function test_uom_is_converted_to_base_units_before_the_price_comparison(): void
    {
        $vendor = Vendor::factory()->create();
        // 1 carton = 24 pieces; agreed price is 100 per piece.
        $item = $this->item(['name' => 'Cola Can 330', 'base_uom' => 'piece', 'uom_conversions' => ['carton' => 24]]);
        $this->contractPrice($vendor, $item, 100);

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'cola can 330', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        // 2 cartons -> 48 pieces -> expected 4800; billed exactly that.
        $this->line($invoice, [
            'raw_item_text' => 'cola can 330', 'quantity' => 2, 'uom' => 'carton',
            'billed_price' => 2400, 'line_total' => 4800,
        ]);

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame(LineStatus::Matched, $line->status);
        $this->assertSame(100, $line->expected_price, 'expected price is per base UOM');
        $this->assertSame(0, (int) $line->variance_amount);
    }

    // ── price comparison ─────────────────────────────────────────────────

    public function test_a_billed_price_within_tolerance_is_matched(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Widget A']);
        $this->contractPrice($vendor, $item, 500); // 10 * 500 = 5000 expected

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'widget a', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        // 5010 vs 5000 -> variance 10, tolerance = ceil(5000 * 50 / 10000) = 25.
        $this->line($invoice, ['raw_item_text' => 'widget a', 'line_total' => 5010]);

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame(LineStatus::Matched, $line->status);
        $this->assertSame(-10, (int) $line->variance_amount);
    }

    public function test_an_overcharge_beyond_tolerance_is_flagged_with_negative_variance(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Widget B']);
        $this->contractPrice($vendor, $item, 500); // expected 5000

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'widget b', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'widget b', 'line_total' => 6000]); // 1000 over

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame(LineStatus::PriceMismatch, $line->status);
        $this->assertSame(500, $line->expected_price);
        $this->assertSame(-1000, (int) $line->variance_amount, 'negative variance = overcharge');
        $this->assertStringContainsStringIgnoringCase('overcharge', $line->mismatch_reason);
    }

    public function test_an_identified_item_with_no_contract_price_is_marked_no_contract(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Uncontracted Thing']);
        // no contract created

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'uncontracted thing', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'uncontracted thing']);

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame($item->id, $line->item_id);
        $this->assertSame(LineStatus::NoContract, $line->status);
        $this->assertNull($line->expected_price);
        $this->assertTrue($line->status->isMismatch());
    }

    public function test_the_contract_price_is_taken_from_the_invoice_date_not_today(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Seasonal Good']);

        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'seasonal good', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        // Price effective only in January; a different (later) contract must be ignored.
        $this->contractPrice($vendor, $item, 500, from: '2026-01-01', to: '2026-01-31');
        $this->contractPrice($vendor, $item, 999, from: '2026-03-01');

        $invoice = $this->invoice($vendor, date: '2026-01-15');
        $this->line($invoice, ['raw_item_text' => 'seasonal good', 'line_total' => 5000]); // 10 * 500

        $line = $this->runMatching($invoice)->lines->first();

        $this->assertSame(LineStatus::Matched, $line->status);
        $this->assertSame(500, $line->expected_price);
    }

    // ── invoice-status derivation (CLAUDE.md rule 3) ──────────────────────

    public function test_the_invoice_becomes_matched_when_every_line_matches(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'All Good Item']);
        $this->contractPrice($vendor, $item, 500);
        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'all good item', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'all good item', 'line_total' => 5000]);
        $this->line($invoice, ['raw_item_text' => 'all good item', 'quantity' => 4, 'line_total' => 2000]);

        $fresh = $this->runMatching($invoice);

        $this->assertSame(InvoiceStatus::Matched, $fresh->status);
        $this->assertSame(0, (int) $fresh->total_variance);
    }

    public function test_the_invoice_needs_review_when_any_single_line_is_flagged(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Mixed Item']);
        $this->contractPrice($vendor, $item, 500);
        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'mixed item', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'mixed item', 'line_total' => 5000]);       // matched
        $this->line($invoice, ['raw_item_text' => 'mixed item', 'line_total' => 9000]);       // overcharge
        $this->line($invoice, ['raw_item_text' => 'nope not a thing at all']);                // not_found

        $fresh = $this->runMatching($invoice);

        $this->assertSame(InvoiceStatus::NeedsReview, $fresh->status);
        $this->assertSame(-4000, (int) $fresh->total_variance, 'sum of line variances');

        $statuses = $fresh->lines->pluck('status')->all();
        $this->assertContains(LineStatus::Matched, $statuses);
        $this->assertContains(LineStatus::PriceMismatch, $statuses);
        $this->assertContains(LineStatus::NotFound, $statuses);
    }

    public function test_status_transitions_are_written_to_invoice_events(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Audited Item']);
        $this->contractPrice($vendor, $item, 500);
        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'audited item', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'audited item', 'line_total' => 5000]);

        $this->runMatching($invoice);

        $toStatuses = $invoice->events()->orderBy('id')->pluck('to_status')->all();
        $this->assertContains('matching', $toStatuses);
        $this->assertContains('matched', $toStatuses);
    }

    // ── the closed loop ──────────────────────────────────────────────────

    public function test_a_confident_fuzzy_match_writes_back_a_vendor_item_alias(): void
    {
        config(['matching.alias_autocreate_confidence' => 0.5]);

        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Whole Wheat Flour 1kg']);
        $this->contractPrice($vendor, $item, 500);

        $invoice = $this->invoice($vendor);
        $raw = 'Whole Wheat Flour 1 kg';
        $this->line($invoice, ['raw_item_text' => $raw, 'line_total' => 5000]);

        $this->runMatching($invoice);

        $this->assertDatabaseHas('vendor_item_aliases', [
            'vendor_id' => $vendor->id,
            'raw_text'  => $raw,
            'item_id'   => $item->id,
        ]);
    }

    public function test_no_alias_is_written_back_when_the_item_cannot_be_resolved(): void
    {
        $vendor = Vendor::factory()->create();
        $this->item(['name' => 'Some Catalog Item']);

        $invoice = $this->invoice($vendor);
        $this->line($invoice, ['raw_item_text' => 'qqxz nothing resembling the catalogue']);

        $this->runMatching($invoice);

        $this->assertDatabaseCount('vendor_item_aliases', 0);
    }

    // ── job guard ────────────────────────────────────────────────────────

    public function test_the_job_is_a_no_op_when_the_invoice_is_not_awaiting_matching(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Late Item']);
        $this->contractPrice($vendor, $item, 500);

        $invoice = $this->invoice($vendor);
        $invoice->update(['status' => InvoiceStatus::Approved]);
        $line = $this->line($invoice, ['raw_item_text' => 'late item']);

        $this->runMatching($invoice);

        $this->assertSame(InvoiceStatus::Approved, $invoice->fresh()->status);
        $this->assertSame(LineStatus::Pending, $line->fresh()->status);
    }

    public function test_match_line_can_be_called_directly_for_a_single_line(): void
    {
        $vendor = Vendor::factory()->create();
        $item   = $this->item(['name' => 'Direct Item']);
        $this->contractPrice($vendor, $item, 500);
        VendorItemAlias::create([
            'vendor_id' => $vendor->id, 'raw_text' => 'direct item', 'item_id' => $item->id, 'confidence' => 1.0,
        ]);

        $invoice = $this->invoice($vendor);
        $line = $this->line($invoice, ['raw_item_text' => 'direct item', 'line_total' => 5000]);

        app(ItemMatchingService::class)->matchLine($line->load('invoice'));

        $this->assertSame(LineStatus::Matched, $line->fresh()->status);
    }
}
