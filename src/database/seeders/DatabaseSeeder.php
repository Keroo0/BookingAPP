<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CourtSeeder::class);

        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (['customer' => '080000000001', 'admin' => '080000000002'] as $role => $phone) {
            User::firstOrCreate(
                ['email' => "$role@example.test"],
                [
                    'name' => ucfirst($role).' Demo',
                    'phone' => $phone,
                    'role' => $role,
                    'password' => 'password',
                ],
            );
        }
    }
}
