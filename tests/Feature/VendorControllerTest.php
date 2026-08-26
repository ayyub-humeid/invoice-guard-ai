<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // ── Index ──

    public function test_index_returns_inertia_page(): void
    {
        Vendor::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get('/vendors');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Vendors/Index')
                ->has('vendors.data', 3)
        );
    }

    public function test_index_filters_by_search(): void
    {
        Vendor::factory()->create(['name' => 'Acme Corp']);
        Vendor::factory()->create(['name' => 'Globex Inc']);

        $response = $this->actingAs($this->user)
            ->get('/vendors?search=Acme');

        $response->assertInertia(fn ($page) =>
            $page->has('vendors.data', 1)
                ->where('vendors.data.0.name', 'Acme Corp')
        );
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/vendors')->assertRedirect('/login');
    }

    // ── Store ──

    public function test_store_creates_vendor(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/vendors', [
                'name'          => 'Test Vendor',
                'tax_number'    => '3123456789013',
                'contact_email' => 'test@vendor.com',
                'contact_phone' => '+966501234567',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('vendors', [
            'name'       => 'Test Vendor',
            'tax_number' => '3123456789013',
        ]);
    }

    public function test_store_validates_required_name(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/vendors', [
                'name' => '',
            ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_validates_unique_tax_number(): void
    {
        Vendor::factory()->create(['tax_number' => '3123456789013']);

        $response = $this->actingAs($this->user)
            ->post('/vendors', [
                'name'       => 'New Vendor',
                'tax_number' => '3123456789013',
            ]);

        $response->assertSessionHasErrors('tax_number');
    }

    public function test_store_validates_email_format(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/vendors', [
                'name'          => 'Test Vendor',
                'contact_email' => 'not-an-email',
            ]);

        $response->assertSessionHasErrors('contact_email');
    }

    // ── Update ──

    public function test_update_modifies_vendor(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->user)
            ->put("/vendors/{$vendor->id}", [
                'name' => 'New Name',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('vendors', [
            'id'   => $vendor->id,
            'name' => 'New Name',
        ]);
    }

    public function test_update_validates_unique_tax_number_ignoring_self(): void
    {
        $vendor1 = Vendor::factory()->create(['tax_number' => '3111111111111']);
        $vendor2 = Vendor::factory()->create(['tax_number' => '3222222222222']);

        // Should fail — tax_number already belongs to vendor1
        $response = $this->actingAs($this->user)
            ->put("/vendors/{$vendor2->id}", [
                'name'       => $vendor2->name,
                'tax_number' => '3111111111111',
            ]);

        $response->assertSessionHasErrors('tax_number');

        // Should pass — vendor1 keeps its own tax_number
        $response = $this->actingAs($this->user)
            ->put("/vendors/{$vendor1->id}", [
                'name'       => 'Updated Name',
                'tax_number' => '3111111111111',
            ]);

        $response->assertSessionDoesntHaveErrors();
    }

    // ── Destroy ──

    public function test_destroy_deletes_vendor(): void
    {
        $vendor = Vendor::factory()->create();

        $response = $this->actingAs($this->user)
            ->delete("/vendors/{$vendor->id}");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
    }
}
