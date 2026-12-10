<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_each_role_receives_a_renderable_dashboard_with_kpis_and_a_chart(): void
    {
        foreach (RoleName::cases() as $roleName) {
            $role = Role::query()->firstOrCreate(['name' => $roleName->value]);
            $user = User::factory()->create(['role_id' => $role->id]);

            $this->actingAs($user)->get(route('dashboard'))
                ->assertOk()
                ->assertSee(__('Key performance indicators'))
                ->assertSee(__('Performance trend'));
        }
    }

    public function test_suspended_users_are_denied_and_signed_out(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);

        $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
        $this->assertGuest();
    }

    public function test_inactive_users_cannot_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['status' => 'inactive']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
