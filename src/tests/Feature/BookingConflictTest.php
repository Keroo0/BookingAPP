<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingConflictTest extends TestCase
{
    use DatabaseTransactions;

    private int $courtId;

    private int $customerId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourtSeeder::class);
        $this->courtId = Court::where('name', 'Lapangan 1')->sole()->id;
        $this->customerId = User::factory()->create()->id;
    }

    private function insert(string $status, int $start, int $end, ?int $courtId = null): void
    {
        $duration = $end - $start;
        DB::table('bookings')->insert([
            'court_id' => $courtId ?? $this->courtId, 'customer_id' => $this->customerId,
            'date' => '2030-01-07', 'start_time' => "$start:00", 'end_time' => "$end:00",
            'period' => "[2030-01-07 $start:00,2030-01-07 $end:00)",
            'duration' => $duration, 'hourly_rate' => 80_000, 'total_amount' => 80_000 * $duration,
            'dp_amount' => 24_000 * $duration, 'status' => $status, 'expires_at' => now()->addMinutes(10),
        ]);
    }

    #[TestWith(['pending_payment'])]
    #[TestWith(['pending_verification'])]
    #[TestWith(['confirmed'])]
    #[TestWith(['reschedule_requested'])]
    public function test_direct_overlapping_writes_are_rejected_for_every_holding_status(string $status): void
    {
        $this->insert($status, 10, 12);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23P01');
        $this->insert('pending_payment', 11, 13);
    }

    public function test_adjacent_ranges_and_another_court_can_coexist_with_released_bookings(): void
    {
        foreach (['expired', 'cancelled', 'completed', 'no_show'] as $status) {
            $this->insert($status, 10, 12);
        }

        $this->insert('confirmed', 10, 12);
        $this->insert('confirmed', 12, 13);
        $this->insert('confirmed', 10, 12, Court::where('name', 'Lapangan 2')->sole()->id);

        $this->assertDatabaseCount('bookings', 7);
    }

    public function test_reactivating_a_conflicting_booking_is_rejected(): void
    {
        $this->insert('confirmed', 10, 12);
        $this->insert('expired', 10, 12);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23P01');
        DB::table('bookings')->where('status', 'expired')->update(['status' => 'confirmed']);
    }

    public function test_period_cannot_disagree_with_the_playing_hours(): void
    {
        $this->insert('confirmed', 10, 12);

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        DB::table('bookings')->where('court_id', $this->courtId)->update(['period' => 'empty']);
    }
}
