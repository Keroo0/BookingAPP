<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'latihan-pagi';

    private function customer(array $attributes = []): User
    {
        return User::factory()->create([
            'email' => 'dian@example.test',
            'password' => self::PASSWORD,
            'role' => 'customer',
        ] + $attributes);
    }

    public function test_guest_can_open_login_form(): void
    {
        $this->withoutVite()->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Login'));
    }

    public function test_customer_can_log_in_and_is_sent_home(): void
    {
        $customer = $this->customer();

        $this->post('/login', ['email' => 'dian@example.test', 'password' => self::PASSWORD])
            ->assertRedirectToRoute('home');

        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_can_log_in_and_is_sent_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => self::PASSWORD,
            'role' => 'admin',
        ]);

        $this->post('/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])
            ->assertRedirectToRoute('dashboard');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_email_is_matched_regardless_of_case_and_spaces(): void
    {
        $customer = $this->customer();

        $this->post('/login', ['email' => '  DIAN@Example.test ', 'password' => self::PASSWORD])
            ->assertRedirectToRoute('home');

        $this->assertAuthenticatedAs($customer);
    }

    #[TestWith(['dian@example.test', 'kata-sandi-salah'])]
    #[TestWith(['tidak-ada@example.test', self::PASSWORD])]
    public function test_wrong_credentials_show_one_generic_message_without_session(string $email, string $password): void
    {
        $this->customer();

        $this->from('/login')->post('/login', compact('email', 'password'))
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    #[TestWith(['email', ''])]
    #[TestWith(['email', 'bukan-email'])]
    #[TestWith(['password', ''])]
    public function test_missing_or_invalid_fields_are_rejected(string $field, string $value): void
    {
        $this->customer();

        $this->post('/login', [$field => $value] + [
            'email' => 'dian@example.test',
            'password' => self::PASSWORD,
        ])->assertSessionHasErrors([$field]);

        $this->assertGuest();
    }

    public function test_repeated_failures_are_throttled(): void
    {
        $customer = $this->customer();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => 'dian@example.test', 'password' => 'salah-'.$attempt]);
        }

        $this->post('/login', ['email' => 'dian@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi sebentar lagi.']);

        $this->assertGuest();
    }

    public function test_signed_in_user_is_redirected_away_from_login(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->get('/login')->assertRedirectToRoute('home');
    }

    public function test_login_renews_the_session_id(): void
    {
        $this->customer();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'dian@example.test', 'password' => self::PASSWORD]);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_logout_ends_the_session_and_returns_home(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer);
        $before = session()->getId();

        $this->post('/logout')->assertRedirectToRoute('home');

        $this->assertGuest();
        $this->assertNotSame($before, session()->getId());
    }

    public function test_guest_cannot_log_out(): void
    {
        $this->post('/logout')->assertRedirectToRoute('login');
    }

    public function test_dashboard_requires_a_session(): void
    {
        $this->get('/dashboard')->assertRedirectToRoute('login');
    }

    public function test_dashboard_shares_the_signed_in_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make(self::PASSWORD)]);

        $this->actingAs($admin)->withoutVite()->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'admin'));
    }
}
