<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Contract;
use App\Models\Item;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Vendors, items and contracts: everyone reads, admin and procurement write. */
class CatalogPermissionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{UserRole, bool}> */
    public static function roles(): array
    {
        return [
            'admin'       => [UserRole::Admin, true],
            'procurement' => [UserRole::Procurement, true],
            'finance'     => [UserRole::Finance, false],
            'warehouse'   => [UserRole::Warehouse, false],
        ];
    }

    #[DataProvider('roles')]
    public function test_who_may_view_and_change_the_catalog(UserRole $role, bool $mayWrite): void
    {
        $user     = User::factory()->create(['role' => $role]);
        $vendor   = Vendor::factory()->create();
        $item     = Item::factory()->create();
        $contract = Contract::create([
            'vendor_id' => $vendor->id, 'contract_number' => 'C-1', 'valid_from' => '2026-01-01',
            'status' => 'active', 'currency' => 'ILS',
        ]);
        $this->actingAs($user);

        foreach (['/vendors', '/items', '/contracts', "/contracts/{$contract->id}"] as $url) {
            $this->get($url)->assertOk()->assertInertia(
                fn (AssertableInertia $page) => $page->where('auth.can.manageCatalog', $mayWrite),
            );
        }

        $writes = [
            ['post', '/vendors'], ['put', "/vendors/{$vendor->id}"], ['delete', "/vendors/{$vendor->id}"],
            ['post', '/items'], ['put', "/items/{$item->id}"], ['delete', "/items/{$item->id}"],
            ['post', '/contracts'], ['put', "/contracts/{$contract->id}"], ['delete', "/contracts/{$contract->id}"],
        ];

        foreach ($writes as [$method, $url]) {
            $status = $this->{$method}($url)->getStatusCode();

            if ($mayWrite) {
                $this->assertNotSame(403, $status, "{$method} {$url}");
            } else {
                $this->assertSame(403, $status, "{$method} {$url}");
            }
        }
    }
}
