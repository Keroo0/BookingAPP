<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    private const CUSTOMER = [
        'name' => 'Dian Putri',
        'phone' => '081234567890',
        'email' => 'dian@example.test',
    ];

    private function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes + self::CUSTOMER + ['role' => 'customer']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/profile')->assertRedirectToRoute('login');
    }

    public function test_admin_cannot_open_customer_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/profile')->assertForbidden();
    }

    public function test_profile_shows_stored_data(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->withoutVite()->get('/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('user.name', self::CUSTOMER['name'])
                ->where('user.phone', self::CUSTOMER['phone'])
                ->where('user.email', self::CUSTOMER['email']));
    }

    public function test_customer_can_update_profile_and_changes_persist(): void
    {
        $customer = $this->customer();
        $update = [
            'name' => 'Dian Lestari',
            'phone' => '081298765432',
            'email' => 'dian.lestari@example.test',
        ];

        $this->actingAs($customer)->put('/profile', $update)
            ->assertRedirectToRoute('profile')
            ->assertInertiaFlash('saved', true);

        $this->assertSame($update, $customer->fresh()->only(['name', 'phone', 'email']));

        $this->actingAs($customer)->withoutVite()->get('/profile')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('user.name', $update['name'])
                ->where('user.phone', $update['phone'])
                ->where('user.email', $update['email']));
    }

    public function test_email_is_normalized_and_can_keep_own_email(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->put('/profile', [
            'email' => '  DIAN@Example.test ',
        ] + self::CUSTOMER)->assertRedirectToRoute('profile');

        $this->assertSame(self::CUSTOMER['email'], $customer->fresh()->email);
    }

    public function test_email_owned_by_another_account_is_rejected_without_changes(): void
    {
        $this->customer(['email' => 'lain@example.test']);
        $customer = $this->customer();

        $this->actingAs($customer)->from('/profile')->put('/profile', [
            'email' => 'LAIN@example.test',
            'name' => 'Nama Baru',
        ] + self::CUSTOMER)
            ->assertRedirect('/profile')
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar.']);

        $this->assertSame(self::CUSTOMER['name'], $customer->fresh()->name);
        $this->assertSame(self::CUSTOMER['email'], $customer->fresh()->email);
    }

    public function test_customer_cannot_change_role(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->put('/profile', ['role' => 'admin'] + self::CUSTOMER)
            ->assertSessionHasErrors(['role']);

        $this->assertSame('customer', $customer->fresh()->role);
    }

    public function test_customer_cannot_touch_another_user(): void
    {
        $other = $this->customer(['email' => 'lain@example.test']);
        $customer = $this->customer();

        $this->actingAs($customer)->put('/profile', ['id' => $other->id] + self::CUSTOMER)
            ->assertSessionHasErrors(['id']);

        $this->assertSame(self::CUSTOMER['name'], $customer->fresh()->name);
        $this->assertSame('lain@example.test', $other->fresh()->email);

        $this->actingAs($customer)->put('/profile/'.$other->id, self::CUSTOMER)->assertNotFound();
    }

    #[TestWith(['name', '  '])]
    #[TestWith(['name', "Dian\0Putri"])]
    #[TestWith(['phone', '081234567'])]
    #[TestWith(['phone', '0812345678901234'])]
    #[TestWith(['phone', '0812345678ab'])]
    #[TestWith(['email', 'invalid'])]
    public function test_invalid_fields_are_rejected_without_changes(string $field, string $value): void
    {
        $customer = $this->customer();

        $this->actingAs($customer)->put('/profile', [$field => $value] + self::CUSTOMER)
            ->assertSessionHasErrors([$field]);

        $this->assertSame(self::CUSTOMER, $customer->fresh()->only(['name', 'phone', 'email']));
    }
}
