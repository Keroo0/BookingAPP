<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BookingAvailabilityTest extends TestCase
{
    use DatabaseTransactions;

    private User $customer;

    private Court $court;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2030, 1, 1)->setTime(9, 30));
        $this->seed(CourtSeeder::class);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->court = Court::where('name', 'Lapangan 1')->sole();
    }

    private function book(string $start, int $duration): void
    {
        $this->actingAs($this->customer)->postJson('/bookings', [
            'court_id' => $this->court->id,
            'date' => '2030-01-07',
            'start_time' => $start,
            'duration' => $duration,
        ])->assertCreated();
    }

    private function availabilityUrl(array $overrides = []): string
    {
        return '/booking/availability?'.http_build_query($overrides + [
            'court_id' => $this->court->id,
            'date' => '2030-01-07',
        ]);
    }

    public function test_availability_lists_hours_covered_by_active_bookings(): void
    {
        $this->getJson($this->availabilityUrl())->assertOk()->assertExactJson(['booked' => []]);

        $this->book('07:00', 2);
        $this->book('09:00', 1);

        $otherCourt = Court::where('name', 'Lapangan 2')->sole();

        $this->getJson($this->availabilityUrl())
            ->assertOk()
            ->assertExactJson(['booked' => ['07:00', '08:00', '09:00']]);

        $this->getJson($this->availabilityUrl(['court_id' => $otherCourt->id, 'date' => '2030-01-07']))
            ->assertOk()
            ->assertExactJson(['booked' => []]);

        $this->getJson($this->availabilityUrl(['date' => '2030-01-08']))
            ->assertOk()
            ->assertExactJson(['booked' => []]);
    }

    public function test_cancelled_and_expired_pending_bookings_do_not_hold_hours(): void
    {
        $this->book('07:00', 2);
        $this->book('09:00', 1);

        Booking::query()->where('start_time', '07:00:00')->update(['status' => BookingStatus::Cancelled]);
        Booking::query()->where('start_time', '09:00:00')->update(['expires_at' => now()->subSecond()]);

        $this->getJson($this->availabilityUrl())->assertOk()->assertExactJson(['booked' => []]);
    }

    public function test_availability_validates_input_and_active_court(): void
    {
        $this->getJson('/booking/availability?court_id='.$this->court->id.'&date=2030-02-30')
            ->assertUnprocessable()->assertJsonValidationErrors('date');

        $this->court->update(['is_active' => false]);

        $this->getJson($this->availabilityUrl())->assertNotFound();
    }
}
