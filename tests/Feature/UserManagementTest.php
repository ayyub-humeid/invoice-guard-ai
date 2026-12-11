<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Boss']);
    }

    private function outsider(): User
    {
        return User::factory()->create(['company_id' => Company::factory()->create()->id]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name'     => 'New Hire',
            'email'    => 'hire@example.test',
            'role'     => 'warehouse',
            'password' => 'secret-pass-1',
            ...$overrides,
        ];
    }

    public function test_admin_adds_an_employee_to_their_own_company(): void
    {
        $this->actingAs($this->admin)
            ->post('/users', $this->payload(['email' => 'Hire@Example.Test', 'company_id' => 999]))
            ->assertSessionHasNoErrors();

        $hire = User::where('email', 'hire@example.test')->firstOrFail();

        $this->assertSame($this->admin->company_id, $hire->company_id);
        $this->assertSame(UserRole::Warehouse, $hire->role);
        $this->assertTrue(Hash::check('secret-pass-1', $hire->password));
        $this->assertTrue($hire->isActive());
    }

    public function test_list_shows_only_the_company_and_applies_filters(): void
    {
        $this->outsider();
        User::factory()->warehouse()->create(['name' => 'Omar']);
        User::factory()->finance()->create(['name' => 'Sara'])->forceFill(['deactivated_at' => now()])->save();

        $names = function (string $query): array {
            $found = [];
            $this->actingAs($this->admin)->get('/users'.$query)->assertInertia(
                function (AssertableInertia $page) use (&$found) {
                    $found = array_column($page->toArray()['props']['users']['data'], 'name');
                },
            );

            return $found;
        };

        $this->assertSame(['Boss', 'Omar', 'Sara'], $names(''));
        $this->assertSame(['Omar'], $names('?search=oma'));
        $this->assertSame(['Omar'], $names('?role=warehouse'));
        $this->assertSame(['Sara'], $names('?status=deactivated'));
        $this->assertSame(['Boss', 'Omar'], $names('?status=active'));
    }

    public function test_only_admins_can_manage_users(): void
    {
        $clerk = User::factory()->finance()->create();

        $this->actingAs($clerk)->get('/users')->assertForbidden();
        $this->actingAs($clerk)->post('/users', $this->payload())->assertForbidden();
        $this->actingAs($clerk)->put("/users/{$this->admin->id}", $this->payload())->assertForbidden();
        $this->actingAs($clerk)->post("/users/{$this->admin->id}/deactivate")->assertForbidden();
    }

    public function test_another_companys_user_cannot_be_touched(): void
    {
        $outsider = $this->outsider();

        $this->actingAs($this->admin)->put("/users/{$outsider->id}", $this->payload())->assertNotFound();
        $this->actingAs($this->admin)->post("/users/{$outsider->id}/deactivate")->assertNotFound();
        $this->assertTrue($outsider->fresh()->isActive());
    }

    public function test_email_must_be_free_across_all_companies(): void
    {
        $outsider = $this->outsider();

        $this->actingAs($this->admin)
            ->post('/users', $this->payload(['email' => strtoupper($outsider->email)]))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_edits_role_and_password_is_kept_when_left_empty(): void
    {
        $clerk = User::factory()->warehouse()->create();
        $password = $clerk->password;

        $this->actingAs($this->admin)
            ->put("/users/{$clerk->id}", [
                'name' => 'Renamed', 'email' => $clerk->email, 'role' => 'finance', 'password' => '',
            ])
            ->assertSessionHasNoErrors();

        $clerk->refresh();
        $this->assertSame('Renamed', $clerk->name);
        $this->assertSame(UserRole::Finance, $clerk->role);
        $this->assertSame($password, $clerk->password);
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $this->actingAs($this->admin)
            ->put("/users/{$this->admin->id}", [
                'name' => 'Boss', 'email' => $this->admin->email, 'role' => 'warehouse',
            ])
            ->assertSessionHas('error');
        $this->actingAs($this->admin)
            ->post("/users/{$this->admin->id}/deactivate")
            ->assertSessionHas('error');

        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
        $this->assertTrue($this->admin->fresh()->isActive());
    }

    public function test_deactivated_user_is_blocked_and_signed_out_until_reactivated(): void
    {
        $clerk = User::factory()->finance()->create(['password' => 'secret-pass-1']);
        $credentials = ['email' => $clerk->email, 'password' => 'secret-pass-1'];

        $this->actingAs($this->admin)->post("/users/{$clerk->id}/deactivate");
        $this->assertFalse($clerk->fresh()->isActive());

        // An open session ends on its next request.
        $this->actingAs($clerk->fresh())->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->post("/users/{$clerk->id}/activate");
        auth()->logout();

        $this->post('/login', $credentials)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($clerk);
    }

    public function test_google_does_not_sign_in_a_deactivated_user(): void
    {
        $clerk = User::factory()->finance()->create();
        $clerk->forceFill(['deactivated_at' => now()])->save();

        Socialite::shouldReceive('driver->user')->andReturn(
            (new GoogleUser())->map(['id' => 'g-1', 'email' => $clerk->email]),
        );

        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
    }
}
