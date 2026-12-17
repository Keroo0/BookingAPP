<?php

namespace Tests\Feature;

use App\Models\Court;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CourtTest extends TestCase
{
    use DatabaseTransactions;

    public function test_repeated_initialization_lists_three_courts_with_hours_and_hourly_rates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('courts', 3);
        $response = $this->getJson('/courts')->assertOk()->assertJsonCount(3);

        foreach (['Lapangan 1', 'Lapangan 2', 'Lapangan 3'] as $index => $name) {
            $response->assertJsonPath("$index.name", $name)
                ->assertJsonPath("$index.id", Court::where('name', $name)->sole()->id)
                ->assertJsonPath("$index.is_active", true)
                ->assertJsonPath("$index.opens_at", '07:00:00')
                ->assertJsonPath("$index.closes_at", '23:00:00')
                ->assertJsonPath("$index.weekday_rate", 80_000)
                ->assertJsonPath("$index.weekend_rate", 100_000);
        }
    }

    public function test_reseeding_preserves_edits_and_inactive_courts_are_excluded(): void
    {
        $this->seed(CourtSeeder::class);
        Court::where('name', 'Lapangan 2')->update(['is_active' => false]);
        Court::where('name', 'Lapangan 3')->update(['weekday_rate' => 90_000, 'opens_at' => '08:00']);

        $this->seed(CourtSeeder::class);

        $this->assertDatabaseCount('courts', 3);
        $this->getJson('/courts')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Lapangan 1')
            ->assertJsonPath('1.name', 'Lapangan 3')
            ->assertJsonPath('1.opens_at', '08:00:00')
            ->assertJsonPath('1.weekday_rate', 90_000);
    }

    public function test_no_courts_are_offered_when_all_are_inactive(): void
    {
        $this->seed(CourtSeeder::class);
        Court::query()->update(['is_active' => false]);

        $this->getJson('/courts')->assertOk()->assertExactJson([]);
    }
}
