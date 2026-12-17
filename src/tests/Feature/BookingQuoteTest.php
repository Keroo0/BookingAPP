<?php

namespace Tests\Feature;

use App\Models\Court;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingQuoteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2030, 1, 1)->setTime(9, 30));
        $this->seed(CourtSeeder::class);
    }

    #[TestWith(['2030-01-07', 2, 80_000, 160_000, 48_000, 112_000, '09:00'])]
    #[TestWith(['2030-01-05', 2, 100_000, 200_000, 60_000, 140_000, '09:00'])]
    #[TestWith(['2030-01-06', 1, 100_000, 100_000, 30_000, 70_000, '08:00'])]
    public function test_quote_uses_play_date_and_duration_ignoring_client_amounts(
        string $date, int $duration, int $rate, int $total, int $deposit, int $balance, string $end
    ): void {
        $this->getJson(route('booking.quote', [
            'court_id' => Court::firstOrFail()->id,
            'date' => $date,
            'start_time' => '07:00',
            'duration' => $duration,
            'total' => 1,
            'deposit' => 0,
        ]))->assertOk()->assertExactJson([
            'hourly_rate' => $rate,
            'end_time' => $end,
            'total' => $total,
            'deposit' => $deposit,
            'balance' => $balance,
        ]);
    }

    public function test_quote_uses_current_court_rate_and_rounds_to_whole_rupiah(): void
    {
        $court = Court::where('name', 'Lapangan 2')->sole();
        $court->update(['weekday_rate' => 85_005]);
        $url = route('booking.quote', [
            'court_id' => $court->id, 'date' => '2030-01-07', 'start_time' => '22:00', 'duration' => 1,
        ]);

        $this->getJson($url)->assertOk()->assertJsonPath('deposit', 25_502)
            ->assertJsonPath('balance', 59_503)->assertJsonPath('end_time', '23:00');

        $court->update(['is_active' => false]);
        $this->getJson($url)->assertNotFound();
    }

    #[TestWith(['2030-01-01', '09:00', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '06:00', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '07:30', 1, 'start_time'])]
    #[TestWith(['2030-01-07', '22:00', 2, 'start_time'])]
    #[TestWith(['2030-01-07', '07:00', 0, 'duration'])]
    #[TestWith(['2030-02-30', '07:00', 1, 'date'])]
    public function test_invalid_range_has_no_quote(string $date, string $start, int $duration, string $field): void
    {
        $this->getJson(route('booking.quote', [
            'court_id' => Court::firstOrFail()->id, 'date' => $date, 'start_time' => $start, 'duration' => $duration,
        ]))->assertUnprocessable()->assertJsonValidationErrors($field);
    }
}
