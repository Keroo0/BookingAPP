<?php

namespace Tests\Feature;

use App\Domain\Booking\ExpireBookings;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpireBookingsTest extends TestCase
{
    use DatabaseTransactions;

    private int $courtId;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2030, 1, 1)->setTime(9, 30));
        $this->seed(CourtSeeder::class);
        $this->courtId = Court::where('name', 'Lapangan 1')->sole()->id;
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    private function insert(string $status, int $start, int $end, array $overrides = []): int
    {
        $duration = $end - $start;
        $hours = fn (int $hour): string => sprintf('%02d:00:00', $hour);

        return DB::table('bookings')->insertGetId($overrides + [
            'court_id' => $this->courtId,
            'customer_id' => $this->customer->id,
            'date' => '2030-01-07',
            'start_time' => $hours($start),
            'end_time' => $hours($end),
            'period' => sprintf('[2030-01-07 %s,2030-01-07 %s)', $hours($start), $hours($end)),
            'duration' => $duration,
            'hourly_rate' => 80_000,
            'total_amount' => 80_000 * $duration,
            'dp_amount' => 24_000 * $duration,
            'status' => $status,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_sweep_command_expires_only_stale_pending_payment_bookings(): void
    {
        $stale = $this->insert('pending_payment', 10, 12, ['expires_at' => now()->subSecond()]);
        $fresh = $this->insert('pending_payment', 12, 13, ['expires_at' => now()->addMinutes(5)]);
        $verifying = $this->insert('pending_verification', 13, 14, ['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:sweep-expired')
            ->expectsOutputToContain('1 booking kedaluwarsa dilepas.')
            ->assertSuccessful();

        $this->assertDatabaseHas('bookings', ['id' => $stale, 'status' => 'expired']);
        $this->assertDatabaseHas('bookings', ['id' => $fresh, 'status' => 'pending_payment']);
        $this->assertDatabaseHas('bookings', ['id' => $verifying, 'status' => 'pending_verification']);
    }

    public function test_repeated_sweeps_do_not_touch_already_expired_bookings(): void
    {
        $id = $this->insert('pending_payment', 10, 12, ['expires_at' => now()->subSecond()]);
        $sweep = app(ExpireBookings::class);

        $this->assertSame(1, $sweep->sweep());
        $updatedAt = DB::table('bookings')->where('id', $id)->value('updated_at');

        $this->travel(1)->seconds();

        $this->assertSame(0, $sweep->sweep());
        $this->assertSame($updatedAt, DB::table('bookings')->where('id', $id)->value('updated_at'));
        $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'expired']);
    }

    public function test_proof_received_before_deadline_keeps_slot_during_verification(): void
    {
        $this->insert('pending_verification', 10, 12, ['expires_at' => now()->subMinute()]);

        $this->artisan('bookings:sweep-expired')->assertSuccessful();

        $this->assertDatabaseHas('bookings', ['status' => 'pending_verification']);
        $this->getJson('/booking/availability?'.http_build_query([
            'court_id' => $this->courtId,
            'date' => '2030-01-07',
        ]))->assertOk()->assertExactJson(['booked' => ['10:00', '11:00']]);

        $this->actingAs($this->customer)->postJson('/bookings', [
            'court_id' => $this->courtId,
            'date' => '2030-01-07',
            'start_time' => '10:00',
            'duration' => 2,
        ])->assertConflict();

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_new_booking_releases_expired_slot_without_waiting_for_scheduler(): void
    {
        $stale = $this->insert('pending_payment', 10, 12, ['expires_at' => now()->subSecond()]);

        $this->getJson('/booking/availability?'.http_build_query([
            'court_id' => $this->courtId,
            'date' => '2030-01-07',
        ]))->assertOk()->assertExactJson(['booked' => []]);

        $this->actingAs($this->customer)->postJson('/bookings', [
            'court_id' => $this->courtId,
            'date' => '2030-01-07',
            'start_time' => '10:00',
            'duration' => 2,
        ])->assertCreated();

        $this->assertDatabaseHas('bookings', ['id' => $stale, 'status' => 'expired']);
        $this->assertDatabaseHas('bookings', ['status' => 'pending_payment']);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_expiry_sweep_is_scheduled_every_minute(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('bookings:sweep-expired')
            ->expectsOutputToContain('* * * * *')
            ->assertSuccessful();
    }
}
