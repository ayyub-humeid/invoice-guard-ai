<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->super = User::factory()->superAdmin()->create();
    }

    public function test_company_admin_cannot_touch_another_admin(): void
    {
        $peer     = User::factory()->create(['password' => 'original-pass']);
        $url      = "/users/{$peer->id}";
        $takeover = ['name' => 'X', 'email' => 'taken@example.test', 'role' => 'warehouse', 'password' => 'new-password-1'];

        $this->actingAs($this->admin)->post("{$url}/deactivate")->assertSessionHas('error');
        $this->actingAs($this->admin)->put($url, $takeover)->assertSessionHas('error');

        $peer->refresh();
        $this->assertTrue($peer->isActive());
        $this->assertSame(UserRole::Admin, $peer->role);
        $this->assertTrue(Hash::check('original-pass', $peer->password));
    }

    public function test_company_admin_cannot_create_or_promote_an_admin(): void
    {
        $clerk = User::factory()->finance()->create();

        foreach (['admin', 'super_admin'] as $role) {
            $this->actingAs($this->admin)
                ->post('/users', ['name' => 'N', 'email' => 'n@example.test', 'role' => $role, 'password' => 'secret-pass-1'])
                ->assertSessionHasErrors('role');
            $this->actingAs($this->admin)
                ->put("/users/{$clerk->id}", ['name' => 'N', 'email' => $clerk->email, 'role' => $role])
                ->assertSessionHasErrors('role');
        }

        $this->assertSame(UserRole::Finance, $clerk->fresh()->role);
    }

    public function test_super_admin_creates_a_company_with_its_first_admin(): void
    {
        $this->actingAs($this->super)->post('/companies', [
            'name' => 'Delta Foods', 'admin_name' => 'Dina', 'admin_email' => 'Dina@Delta.test', 'admin_password' => 'secret-pass-1',
        ])->assertSessionHasNoErrors();

        $dina = User::where('email', 'dina@delta.test')->firstOrFail();

        $this->assertSame('Delta Foods', $dina->company->name);
        $this->assertSame(UserRole::Admin, $dina->role);
    }

    public function test_super_admin_manages_admins_of_any_company(): void
    {
        $base = "/companies/{$this->admin->company_id}/users";

        $this->actingAs($this->super)->get($base)->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('Users/Index')->where('canManageAdmins', true),
        );
        $this->actingAs($this->super)->post("{$base}/{$this->admin->id}/deactivate")->assertSessionHas('success');
        $this->assertFalse($this->admin->fresh()->isActive());

        $this->actingAs($this->super)->post("{$base}/{$this->admin->id}/activate");
        $this->assertTrue($this->admin->fresh()->isActive());

        $this->actingAs($this->super)
            ->post($base, ['name' => 'Second', 'email' => 's@example.test', 'role' => 'admin', 'password' => 'secret-pass-1'])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->admin->company_id, User::where('email', 's@example.test')->value('company_id'));
    }

    public function test_a_user_is_only_reachable_through_their_own_company(): void
    {
        $other = Company::factory()->create();

        $this->actingAs($this->super)
            ->post("/companies/{$other->id}/users/{$this->admin->id}/deactivate")
            ->assertNotFound();
        $this->actingAs($this->super)
            ->post("/companies/{$this->admin->company_id}/users/{$this->super->id}/deactivate")
            ->assertNotFound();
    }

    public function test_company_users_cannot_reach_the_platform_pages(): void
    {
        $base = "/companies/{$this->admin->company_id}/users";

        $this->actingAs($this->admin)->get('/companies')->assertForbidden();
        $this->actingAs($this->admin)->post('/companies', [])->assertForbidden();
        $this->actingAs($this->admin)->get($base)->assertForbidden();
    }

    public function test_super_admin_has_no_access_to_company_data(): void
    {
        $this->actingAs($this->super)->get('/dashboard')->assertRedirect('/companies');

        foreach (['/invoices', '/vendors', '/items', '/contracts', '/inventory', '/users', '/review-center', '/batches'] as $url) {
            $this->actingAs($this->super)->get($url)->assertForbidden();
        }

        $this->actingAs($this->super)->get('/profile/settings')->assertOk();
    }

    public function test_the_command_promotes_an_existing_account(): void
    {
        $this->artisan('users:super-admin', ['email' => $this->admin->email])->assertSuccessful();

        $this->admin->refresh();
        $this->assertTrue($this->admin->isSuperAdmin());
        $this->assertNull($this->admin->company_id);
    }
}
