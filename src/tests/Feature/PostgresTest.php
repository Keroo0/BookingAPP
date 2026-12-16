<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PostgresTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('icon_futsal_test', DB::scalar('SELECT current_database()'));
    }

    public function test_demo_accounts_are_repeatable_and_passwords_are_hashed(): void
    {
        $this->seed();
        $this->seed();

        foreach (['customer', 'admin'] as $role) {
            $user = User::where('email', "$role@example.test")->sole();
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_new_users_default_to_customer_and_role_is_protected(): void
    {
        $user = User::factory()->create()->refresh();
        $this->assertSame('customer', $user->role);
        $this->assertFalse($user->isFillable('role'));

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        $user->forceFill(['role' => 'owner'])->save();
    }

    public function test_range_constraint_rejects_only_overlaps_on_same_court(): void
    {
        DB::statement('CREATE TEMP TABLE slot_probe (
            court_id integer, period tsrange,
            EXCLUDE USING gist (court_id WITH =, period WITH &&)
        ) ON COMMIT DROP');

        $insert = fn (int $court, string $from, string $to) => DB::insert(
            'INSERT INTO slot_probe VALUES (?, tsrange(?, ?))',
            [$court, "2030-01-01 $from", "2030-01-01 $to"]
        );

        $insert(1, '07:00', '09:00');
        $insert(1, '09:00', '10:00');
        $insert(2, '07:00', '09:00');

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23P01');
        $insert(1, '08:00', '09:00');
    }
}
