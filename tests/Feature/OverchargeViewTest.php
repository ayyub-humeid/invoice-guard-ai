<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OverchargeViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_overcharged_view_lists_the_invoices_behind_the_dashboard_total(): void
    {
        $user = User::factory()->create();
        $over = Invoice::factory()->create();
        InvoiceLine::factory()->create(['invoice_id' => $over->id, 'variance_amount' => 500]);
        $fair = Invoice::factory()->create();
        InvoiceLine::factory()->create(['invoice_id' => $fair->id, 'variance_amount' => 0]);

        $this->actingAs($user)->get('/invoices?view=overcharged')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('invoices.data.0.id', $over->id)
                ->has('invoices.data', 1)
                ->where('viewCounts.overcharged', 1),
        );
        $this->actingAs($user)->get('/dashboard')->assertInertia(
            fn (AssertableInertia $page) => $page->where('stats.total_overcharges', 500),
        );
    }
}
