<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingCreationTest extends TestCase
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

    /** @return array<string, int|string> */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'court_id' => $this->court->id,
            'date' => '2030-01-07',
            'start_time' => '07:00',
            'duration' => 2,
        ];
    }

    public function test_customer_creates_pending_booking_for_self_with_server_price_and_ten_minute_hold(): void
    {
        $this->actingAs($this->customer)->postJson('/bookings', $this->payload([
            'total_amount' => 1,
            'dp_amount' => 0,
            'hourly_rate' => 1,
            'status' => 'confirmed',
        ]))->assertCreated()
            ->assertJsonPath('customer_id', $this->customer->id)
            ->assertJsonPath('status', 'pending_payment')
            ->assertJsonPath('hourly_rate', 80_000)
            ->assertJsonPath('total_amount', 160_000)
            ->assertJsonPath('dp_amount', 48_000)
            ->assertJsonPath('end_time', '09:00');

        $booking = Booking::sole();
        $this->assertSame($this->customer->id, $booking->customer_id);
        $this->assertSame($this->court->id, $booking->court_id);
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame('2030-01-07', $booking->date);
        $this->assertSame('07:00', substr($booking->start_time, 0, 5));
        $this->assertSame('09:00', substr($booking->end_time, 0, 5));
        $this->assertSame(2, $booking->duration);
        $this->assertSame('IF-300107-'.str_pad((string) $booking->id, 3, '0', STR_PAD_LEFT), $booking->booking_code);
        $this->assertSame(now()->addMinutes(10)->toDateTimeString(), $booking->expires_at->toDateTimeString());
    }

    public function test_weekend_booking_uses_weekend_rate(): void
    {
        $this->actingAs($this->customer)->postJson('/bookings', $this->payload([
            'date' => '2030-01-05',
        ]))->assertCreated()
            ->assertJsonPath('hourly_rate', 100_000)
            ->assertJsonPath('total_amount', 200_000)
            ->assertJsonPath('dp_amount', 60_000);
    }

    public function test_admin_records_booking_for_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/bookings', $this->payload([
            'customer_id' => $this->customer->id,
        ]))->assertCreated()
            ->assertJsonPath('customer_id', $this->customer->id);

        $this->assertDatabaseHas('bookings', [
            'customer_id' => $this->customer->id,
            'status' => 'pending_payment',
        ]);
    }

    public function test_customer_cannot_book_for_someone_else(): void
    {
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($this->customer)->postJson('/bookings', $this->payload([
            'customer_id' => $other->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('customer_id');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_admin_must_choose_an_existing_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/bookings', $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('customer_id');

        $this->actingAs($admin)->postJson('/bookings', $this->payload([
            'customer_id' => $admin->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    }

    public function test_guest_cannot_create_booking(): void
    {
        $this->post('/bookings', $this->payload())->assertRedirectToRoute('login');
        $this->assertDatabaseCount('bookings', 0);
    }

    #[TestWith(['2030-01-01', '08:00', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '06:00', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '07:30', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '22:00', 2, 'start_time'])]
    #[TestWith(['2030-01-07', '07:00', 0, 'duration'])]
    #[TestWith(['2030-02-30', '07:00', 1, 'date'])]
    public function test_invalid_booking_time_is_rejected(string $date, string $start, int $duration, string $field): void
    {
        $this->actingAs($this->customer)->postJson('/bookings', $this->payload([
            'date' => $date,
            'start_time' => $start,
            'duration' => $duration,
        ]))->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_inactive_court_cannot_be_booked(): void
    {
        $this->court->update(['is_active' => false]);

        $this->actingAs($this->customer)->postJson('/bookings', $this->payload())->assertNotFound();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_active_booking_holds_slot_but_adjacent_and_other_court_are_allowed(): void
    {
        $other = User::factory()->create(['role' => 'customer']);
        $otherCourt = Court::where('name', 'Lapangan 2')->sole();

        $this->actingAs($this->customer)->postJson('/bookings', $this->payload())->assertCreated();

        $this->actingAs($other)->postJson('/bookings', $this->payload([
            'start_time' => '08:00',
            'duration' => 1,
        ]))->assertConflict()->assertJsonPath('message', 'Slot baru saja diambil orang lain. Pilih jam atau tanggal lain.');

        $this->actingAs($other)->postJson('/bookings', $this->payload([
            'start_time' => '09:00',
            'duration' => 1,
        ]))->assertCreated();

        $this->actingAs($other)->postJson('/bookings', $this->payload([
            'court_id' => $otherCourt->id,
            'start_time' => '07:00',
            'duration' => 2,
        ]))->assertCreated();

        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_expired_pending_booking_no_longer_holds_slot(): void
    {
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($this->customer)->postJson('/bookings', $this->payload())->assertCreated();
        Booking::query()->update(['expires_at' => now()->subSecond()]);

        $this->actingAs($other)->postJson('/bookings', $this->payload())->assertCreated();
        $this->assertDatabaseHas('bookings', ['customer_id' => $this->customer->id, 'status' => 'expired']);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_booking_confirmation_page_is_only_for_owner_or_admin(): void
    {
        $id = $this->actingAs($this->customer)->postJson('/bookings', $this->payload())->assertCreated()->json('id');
        $other = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($this->customer)->withoutVite()->get("/bookings/$id")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookingDetail')
                ->where('booking.booking_code', 'IF-300107-'.str_pad((string) $id, 3, '0', STR_PAD_LEFT))
                ->where('booking.status', 'pending_payment')
                ->where('booking.balance', 112_000));

        $this->actingAs($other)->withoutVite()->get("/bookings/$id")->assertForbidden();
        $this->actingAs($admin)->withoutVite()->get("/bookings/$id")->assertOk();
    }
}
