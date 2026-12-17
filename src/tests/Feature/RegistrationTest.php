<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use DatabaseTransactions;

    private const CUSTOMER = [
        'name' => 'Dian Putri',
        'phone' => '081234567890',
        'email' => 'dian@example.test',
        'password' => 'latihan-pagi',
    ];

    public function test_guest_can_open_registration_form(): void
    {
        $this->withoutVite()->get('/register')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Register'));
    }

    public function test_registration_creates_one_customer_and_redirects_with_confirmation(): void
    {
        $count = User::count();

        $this->post('/register', ['email' => ' Dian@Example.test '] + self::CUSTOMER)
            ->assertRedirectToRoute('home')
            ->assertInertiaFlash('registered', true);

        $this->assertDatabaseCount('users', $count + 1);
        $customer = User::where('email', self::CUSTOMER['email'])->sole();
        $this->assertSame(self::CUSTOMER['name'], $customer->name);
        $this->assertSame(self::CUSTOMER['phone'], $customer->phone);
        $this->assertSame('customer', $customer->role);
        $this->assertTrue(Hash::check(self::CUSTOMER['password'], $customer->password));
        $this->assertGuest();
    }

    public function test_json_registration_returns_created_without_credentials(): void
    {
        $this->postJson('/register', self::CUSTOMER)
            ->assertCreated()
            ->assertJsonMissingPath('password');

        $this->assertDatabaseHas('users', ['email' => self::CUSTOMER['email'], 'role' => 'customer']);
    }

    public function test_duplicate_email_is_rejected_regardless_of_case(): void
    {
        $existing = User::factory()->create(['email' => 'Dian@Example.test']);
        $count = User::count();

        $this->from('/register')->post('/register', ['email' => 'DIAN@example.test'] + self::CUSTOMER)
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);

        $this->assertDatabaseCount('users', $count);
        $this->assertSame($existing->password, $existing->fresh()->password);
    }

    public function test_missing_fields_return_individual_errors(): void
    {
        $this->post('/register')->assertSessionHasErrors(['name', 'phone', 'email', 'password']);
    }

    #[TestWith(['name', '  '])]
    #[TestWith(['name', "Dian\0Putri"])]
    #[TestWith(['phone', '081234567'])]
    #[TestWith(['phone', '0812345678901234'])]
    #[TestWith(['phone', '0812345678ab'])]
    #[TestWith(['email', 'invalid'])]
    #[TestWith(['password', '1234567'])]
    #[TestWith(['password', "latihan\0pagi"])]
    #[TestWith(['password', '12345678901234567890123456789012345678901234567890123456789012345678901é'])]
    #[TestWith(['role', 'admin'])]
    public function test_invalid_fields_and_role_injection_prevent_registration(string $field, string $value): void
    {
        $count = User::count();

        $this->post('/register', [$field => $value] + self::CUSTOMER)
            ->assertSessionHasErrors([$field]);

        $this->assertDatabaseCount('users', $count);
    }

    public function test_signed_in_user_cannot_register_another_account(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/register', self::CUSTOMER)->assertRedirectToRoute('home');

        $this->assertDatabaseMissing('users', ['email' => self::CUSTOMER['email']]);
    }
}
