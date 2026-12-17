<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['Lapangan 1', 'Lapangan 2', 'Lapangan 3'] as $name) {
            Court::firstOrCreate(['name' => $name], [
                'opens_at' => '07:00:00',
                'closes_at' => '23:00:00',
                'weekday_rate' => 80_000,
                'weekend_rate' => 100_000,
            ]);
        }
    }
}
