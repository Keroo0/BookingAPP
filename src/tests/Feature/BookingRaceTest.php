<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingRaceTest extends TestCase
{
    public function test_two_concurrent_clients_can_only_create_one_overlapping_booking(): void
    {
        $this->assertSame('icon_futsal_test', DB::scalar('SELECT current_database()'));
        // Workers need committed fixtures, so this test cleans up its own rows.
        $court = Court::create([
            'name' => 'Race '.Str::uuid(),
            'opens_at' => '07:00', 'closes_at' => '23:00',
            'weekday_rate' => 80_000, 'weekend_rate' => 100_000,
        ]);
        $clients = [];
        $customers = collect();

        try {
            $customers = User::factory()->count(2)->create();
            $date = now('Asia/Jakarta')->addWeek()->toDateString();

            // Hold the court until both HTTP requests are waiting for its lock.
            DB::transaction(function () use ($court, $customers, $date, &$clients): void {
                Court::lockForUpdate()->findOrFail($court->id);
                foreach (['07:00', '08:00'] as $index => $start) {
                    $clients[] = Process::env([
                        'APP_ENV' => 'testing', 'DB_DATABASE' => 'icon_futsal_test',
                        'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array',
                    ])->start([
                        PHP_BINARY, base_path('tests/Support/booking-client.php'),
                        (string) $court->id, (string) $customers[$index]->id, $date, $start,
                    ]);
                }

                $deadline = microtime(true) + 15;
                do {
                    DB::select('SELECT pg_stat_clear_snapshot()');
                    $waiting = DB::scalar("SELECT count(*) FROM pg_stat_activity
                        WHERE application_name = ? AND wait_event_type = 'Lock'
                        AND query ILIKE '%courts%for update%'", ["booking-race-$court->id"]);
                    if ($waiting === 2) {
                        return;
                    }
                    foreach ($clients as $client) {
                        if (! $client->running()) {
                            $this->fail('Client finished before locking the court: '.$client->output().$client->errorOutput());
                        }
                    }
                    usleep(25_000);
                } while (microtime(true) < $deadline);

                $this->fail('Both clients must wait for the same court lock.');
            });

            $statuses = array_map(fn ($client) => $client->wait()->throw()->output(), $clients);
            $this->assertEqualsCanonicalizing(['201', '409'], $statuses);
            $this->assertSame(1, Booking::where('court_id', $court->id)->count());
        } finally {
            foreach ($clients as $client) {
                if ($client->running()) {
                    $client->stop();
                }
            }
            Booking::where('court_id', $court->id)->delete();
            $court->delete();
            User::whereKey($customers->pluck('id')->all())->delete();
        }
    }
}
