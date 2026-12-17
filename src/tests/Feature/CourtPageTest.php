<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CourtPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_visitor_sees_active_courts_with_hours_and_both_rates(): void
    {
        $this->seed(CourtSeeder::class);

        $this->withoutVite()->get('/courts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courts')
                ->where('role', 'guest')
                ->has('courts', 3)
                ->where('courts.0.name', 'Lapangan 1')
                ->where('courts.0.opens_at', '07:00:00')
                ->where('courts.0.closes_at', '23:00:00')
                ->where('courts.0.weekday_rate', 80_000)
                ->where('courts.0.weekend_rate', 100_000));
    }

    public function test_inactive_courts_are_hidden_and_empty_state_is_reachable(): void
    {
        $this->seed(CourtSeeder::class);
        Court::where('name', 'Lapangan 2')->update(['is_active' => false]);

        $this->withoutVite()->get('/courts')
            ->assertInertia(fn (Assert $page) => $page->has('courts', 2));

        Court::query()->update(['is_active' => false]);

        $this->withoutVite()->get('/courts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Courts')
                ->where('courts', []));
    }

    public function test_signed_in_customer_sees_their_role_on_courts_page(): void
    {
        $this->seed(CourtSeeder::class);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->withoutVite()->get('/courts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('role', 'customer'));
    }

    public function test_selecting_court_carries_its_identity_to_next_step(): void
    {
        $this->seed(CourtSeeder::class);
        $court = Court::where('name', 'Lapangan 2')->sole();

        $this->withoutVite()->get('/booking?court='.$court->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Booking')
                ->where('court.id', $court->id)
                ->where('court.name', 'Lapangan 2')
                ->where('court.opens_at', '07:00:00')
                ->where('court.closes_at', '23:00:00')
                ->where('court.weekday_rate', 80_000)
                ->where('court.weekend_rate', 100_000));
    }

    public function test_inactive_or_unknown_court_cannot_be_selected(): void
    {
        $this->seed(CourtSeeder::class);
        $court = Court::where('name', 'Lapangan 2')->sole();
        $court->update(['is_active' => false]);

        $this->get('/booking?court='.$court->id)->assertNotFound();
        $this->get('/booking?court=999999')->assertNotFound();
        $this->get('/booking')->assertNotFound();
    }
}
