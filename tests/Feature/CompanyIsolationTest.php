<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Item;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ItemMatchingService;
use App\Tenancy\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Embeddings;
use Laravel\Fortify\Features;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use RuntimeException;
use Tests\TestCase;

class CompanyIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Company $other;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->other = Company::factory()->create();
        $this->user  = User::factory()->create();
    }

    /** Create a record owned by the other company. */
    private function theirs(callable $make): mixed
    {
        return CompanyContext::runFor($this->other->id, \Closure::fromCallable($make));
    }

    public function test_queries_see_only_the_current_company(): void
    {
        $this->theirs(fn () => Vendor::factory()->create());
        $mine = Vendor::factory()->create();

        $this->assertSame([$mine->id], Vendor::pluck('id')->all());
    }

    public function test_nothing_is_visible_without_a_company(): void
    {
        Vendor::factory()->create();
        CompanyContext::set(null);

        $this->assertSame(0, Vendor::count());
    }

    public function test_company_id_cannot_be_mass_assigned(): void
    {
        $vendor = Vendor::create(['name' => 'Spoof', 'company_id' => $this->other->id]);

        $this->assertSame($this->user->company_id, $vendor->company_id);
    }

    public function test_another_companys_records_are_not_found_by_url(): void
    {
        [$invoice, $contract, $vendor, $batch] = $this->theirs(fn () => [
            Invoice::factory()->create(),
            Contract::create(['vendor_id' => Vendor::factory()->create()->id, 'contract_number' => 'T-1', 'valid_from' => '2026-01-01']),
            Vendor::factory()->create(),
            Batch::factory()->create(),
        ]);

        $this->actingAs($this->user);

        $this->get("/invoices/{$invoice->id}")->assertNotFound();
        $this->get("/invoices/{$invoice->id}/review")->assertNotFound();
        $this->get("/contracts/{$contract->id}")->assertNotFound();
        $this->get("/batches/{$batch->id}")->assertNotFound();
        $this->delete("/vendors/{$vendor->id}")->assertNotFound();
    }

    public function test_another_companys_ids_fail_validation(): void
    {
        [$vendor, $invoice] = $this->theirs(fn () => [Vendor::factory()->create(), Invoice::factory()->create()]);

        $this->actingAs($this->user);

        $this->post('/batches', ['name' => 'x', 'vendor_id' => $vendor->id])->assertSessionHasErrors('vendor_id');
        $this->post('/invoices/move-batch', ['invoice_ids' => [$invoice->id], 'batch_id' => null])
            ->assertSessionHasErrors('invoice_ids.0');
    }

    public function test_two_companies_may_use_the_same_tax_number(): void
    {
        $this->theirs(fn () => Vendor::factory()->create(['tax_number' => '512345678']));

        $this->actingAs($this->user)
            ->post('/vendors', ['name' => 'Mine', 'tax_number' => '512345678'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Vendor::count());
    }

    public function test_item_matching_never_suggests_another_companys_item(): void
    {
        Embeddings::fake(fn () => throw new RuntimeException('offline'));
        $this->theirs(fn () => Item::factory()->create(['name' => 'Olive Oil 1 Litre']));

        $vendor  = Vendor::factory()->create();
        $invoice = Invoice::factory()->create(['vendor_id' => $vendor->id]);

        foreach (['Olive Oil 1 Litre', 'Olive Oil 1 Litre - carton of 12'] as $text) {
            $line = InvoiceLine::factory()->create(['invoice_id' => $invoice->id, 'item_id' => null, 'raw_item_text' => $text]);

            $this->assertSame('unknown', app(ItemMatchingService::class)->matchLine($line)->outcome);
        }
    }

    public function test_dashboard_counts_only_the_current_company(): void
    {
        $this->theirs(fn () => Invoice::factory()->needsReview()->create());

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertInertia(fn ($page) => $page->where('stats.review_queue', 0));
    }

    public function test_public_registration_is_closed(): void
    {
        $this->assertFalse(Features::enabled(Features::registration()));
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'x', 'email' => 'x@x.test'])->assertNotFound();
    }

    public function test_google_sign_in_never_creates_an_account(): void
    {
        $google = (new GoogleUser())->map(['id' => 'g-1', 'name' => 'Stranger', 'email' => 'stranger@x.test']);
        Socialite::shouldReceive('driver->user')->andReturn($google);

        $this->get('/auth/google/callback')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull(User::where('email', 'stranger@x.test')->first());
    }
}
