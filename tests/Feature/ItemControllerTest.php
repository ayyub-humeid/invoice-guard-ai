<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemControllerTest extends TestCase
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
        Item::factory()->count(3)->create();

        $response = $this->actingAs($this->user)
            ->get('/items');

        $response->assertOk();
        $response->assertInertia(fn ($page) =>
            $page->component('Items/Index')
                ->has('items.data', 3)
        );
    }

    public function test_index_filters_by_search(): void
    {
        Item::factory()->create(['name' => 'Olive Oil']);
        Item::factory()->create(['name' => 'Rice Bag']);

        $response = $this->actingAs($this->user)
            ->get('/items?search=Olive');

        $response->assertInertia(fn ($page) =>
            $page->has('items.data', 1)
                ->where('items.data.0.name', 'Olive Oil')
        );
    }

    public function test_index_requires_auth(): void
    {
        $this->get('/items')->assertRedirect('/login');
    }

    // ── Store ──

    public function test_store_creates_item(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name'            => 'Test Item',
                'sku'             => 'TI-001',
                'base_uom'        => 'piece',
                'uom_conversions' => ['carton' => 24, 'box' => 12],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('items', [
            'name'     => 'Test Item',
            'sku'      => 'TI-001',
            'base_uom' => 'piece',
        ]);
    }

    public function test_store_validates_required_name(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name'     => '',
                'base_uom' => 'piece',
            ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_validates_required_base_uom(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name' => 'Test Item',
            ]);

        $response->assertSessionHasErrors('base_uom');
    }

    public function test_store_validates_base_uom_in_allowed_list(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name'     => 'Test Item',
                'base_uom' => 'gallon', // not in allowed list
            ]);

        $response->assertSessionHasErrors('base_uom');
    }

    public function test_store_validates_uom_conversions_numeric(): void
    {
        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name'            => 'Test Item',
                'base_uom'        => 'piece',
                'uom_conversions' => ['carton' => 'not-a-number'],
            ]);

        $response->assertSessionHasErrors('uom_conversions.carton');
    }

    public function test_store_validates_unique_sku(): void
    {
        Item::factory()->create(['sku' => 'SKU-001']);

        $response = $this->actingAs($this->user)
            ->post('/items', [
                'name'     => 'New Item',
                'sku'      => 'SKU-001',
                'base_uom' => 'piece',
            ]);

        $response->assertSessionHasErrors('sku');
    }

    // ── Update ──

    public function test_update_modifies_item(): void
    {
        $item = Item::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->user)
            ->put("/items/{$item->id}", [
                'name'     => 'New Name',
                'base_uom' => $item->base_uom,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('items', [
            'id'   => $item->id,
            'name' => 'New Name',
        ]);
    }

    public function test_update_validates_unique_sku_ignoring_self(): void
    {
        $item1 = Item::factory()->create(['sku' => 'SKU-AAA']);
        $item2 = Item::factory()->create(['sku' => 'SKU-BBB']);

        // Should fail — SKU already belongs to item1
        $response = $this->actingAs($this->user)
            ->put("/items/{$item2->id}", [
                'name'     => $item2->name,
                'sku'      => 'SKU-AAA',
                'base_uom' => $item2->base_uom,
            ]);

        $response->assertSessionHasErrors('sku');

        // Should pass — item1 keeps its own SKU
        $response = $this->actingAs($this->user)
            ->put("/items/{$item1->id}", [
                'name'     => 'Updated',
                'sku'      => 'SKU-AAA',
                'base_uom' => $item1->base_uom,
            ]);

        $response->assertSessionDoesntHaveErrors();
    }

    // ── Destroy ──

    public function test_destroy_deletes_item(): void
    {
        $item = Item::factory()->create();

        $response = $this->actingAs($this->user)
            ->delete("/items/{$item->id}");

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }
}
