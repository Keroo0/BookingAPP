<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_login_from_private_page(): void
    {
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }

    public function test_customer_receives_403_on_admin_page(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->withoutVite()->get('/dashboard')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Error/403')
                ->where('role', 'customer'));
    }

    public function test_customer_receives_403_json_for_json_requests(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->getJson('/dashboard')
            ->assertForbidden()
            ->assertJsonMissingPath('component');
    }

    public function test_admin_can_open_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->withoutVite()->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'admin'));
    }
}
