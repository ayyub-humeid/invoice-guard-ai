<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Models\Vendor;
use App\Tenancy\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** The super admin looking at one company's data, without being able to change it. */
class CompanyViewTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $admin;

    private Vendor $mine;

    private Vendor $theirs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin  = User::factory()->create();
        $this->mine   = Vendor::factory()->create();
        $this->theirs = CompanyContext::runFor(Company::factory()->create()->id, fn () => Vendor::factory()->create());
        $this->super  = User::factory()->superAdmin()->create();
    }

    private function enter(): void
    {
        $this->actingAs($this->super)
            ->post("/companies/{$this->admin->company_id}/view")
            ->assertRedirect('/dashboard');
    }

    public function test_super_admin_sees_only_the_chosen_companys_data(): void
    {
        $this->enter();

        $this->get('/vendors')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('vendors.data', 1)
                ->where('vendors.data.0.id', $this->mine->id)
                ->where('auth.viewing.id', $this->admin->company_id)
                ->where('auth.can.write', false)
                ->where('auth.can.manageCatalog', false),
        );

        foreach (['/dashboard', '/invoices', '/items', '/contracts', '/inventory', '/review-center', '/batches'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_nothing_can_be_changed_while_viewing(): void
    {
        $this->enter();
        $url = "/vendors/{$this->mine->id}";

        $this->put($url, ['name' => 'Changed'])->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->post('/vendors', ['name' => 'New'])->assertForbidden();
        $this->post('/invoices')->assertForbidden();
        $this->post('/batches', ['name' => 'New'])->assertForbidden();

        $this->assertSame($this->mine->name, $this->mine->fresh()->name);
    }

    public function test_leaving_the_view_hides_the_data_again(): void
    {
        $this->enter();

        $this->delete('/company-view')->assertRedirect('/companies');

        $this->get('/vendors')->assertForbidden();
    }

    public function test_company_users_cannot_switch_companies(): void
    {
        $this->actingAs($this->admin)
            ->post("/companies/{$this->theirs->company_id}/view")
            ->assertForbidden();

        // A forged session value changes nothing for a company user.
        $this->withSession(['viewing_company_id' => $this->theirs->company_id])
            ->get('/vendors')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('vendors.data.0.id', $this->mine->id)
                ->where('auth.viewing', null)
                ->where('auth.can.write', true));
    }
}
