<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private int $courtId;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        $this->seed(CourtSeeder::class);
        $this->courtId = Court::where('name', 'Lapangan 1')->sole()->id;
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    /** @param array<string, mixed> $overrides */
    private function insertBooking(int $customerId, string $status, int $hour, array $overrides = []): int
    {
        $start = sprintf('%02d:00:00', $hour);
        $end = sprintf('%02d:00:00', $hour + 2);
        $date = $overrides['date'] ?? '2030-01-07';

        return DB::table('bookings')->insertGetId($overrides + [
            'booking_code' => 'IF-TEST-'.$customerId.'-'.$hour.'-'.$status,
            'court_id' => $this->courtId,
            'customer_id' => $customerId,
            'date' => '2030-01-07',
            'start_time' => $start,
            'end_time' => $end,
            'period' => sprintf('[%s %s,%s %s)', $date, $start, $date, $end),
            'duration' => 2,
            'hourly_rate' => 80_000,
            'total_amount' => 160_000,
            'dp_amount' => 48_000,
            'status' => $status,
            'expires_at' => $status === 'pending_payment' ? now('UTC')->addMinutes(10) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/bookings')->assertRedirectToRoute('login');
    }

    public function test_customer_without_bookings_sees_empty_history_with_search_access(): void
    {
        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookingHistory')
                ->where('role', 'customer')
                ->where('bookings', []));
    }

    public function test_history_lists_only_own_bookings_newest_first_with_full_card_data(): void
    {
        $other = User::factory()->create(['role' => 'customer']);
        $older = $this->insertBooking($this->customer->id, 'confirmed', 8);
        $newer = $this->insertBooking($this->customer->id, 'pending_payment', 10);
        $this->insertBooking($other->id, 'confirmed', 12);

        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookingHistory')
                ->has('bookings', 2)
                ->where('bookings.0.id', $newer)
                ->where('bookings.0.booking_code', 'IF-TEST-'.$this->customer->id.'-10-pending_payment')
                ->where('bookings.0.court', 'Lapangan 1')
                ->where('bookings.0.date', '2030-01-07')
                ->where('bookings.0.start_time', '10:00')
                ->where('bookings.0.end_time', '12:00')
                ->where('bookings.0.duration', 2)
                ->where('bookings.0.total_amount', 160_000)
                ->where('bookings.0.dp_amount', 48_000)
                ->where('bookings.0.balance', 112_000)
                ->where('bookings.0.status', 'pending_payment')
                ->where('bookings.0.status_label', 'Menunggu bayar')
                ->where('bookings.1.id', $older)
                ->where('bookings.1.status', 'confirmed')
                ->where('bookings.1.status_label', 'Terkonfirmasi'));
    }

    public function test_all_eight_statuses_are_listed_with_matching_labels(): void
    {
        foreach (BookingStatus::cases() as $index => $status) {
            $this->insertBooking($this->customer->id, $status->value, 7 + $index * 2);
        }

        $labels = [
            'pending_payment' => 'Menunggu bayar',
            'pending_verification' => 'Menunggu verifikasi',
            'confirmed' => 'Terkonfirmasi',
            'reschedule_requested' => 'Reschedule diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
            'no_show' => 'Tidak hadir',
        ];

        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($labels): void {
                $page->component('BookingHistory')->has('bookings', 8);
                $byStatus = collect($page->toArray()['props']['bookings'])->keyBy('status');
                foreach ($labels as $status => $label) {
                    $this->assertSame($label, $byStatus[$status]['status_label'] ?? null, "Label untuk $status salah.");
                }
            });
    }

    public function test_stale_pending_payment_is_shown_as_expired(): void
    {
        $this->travel(11)->minutes();
        $this->insertBooking($this->customer->id, 'pending_payment', 7, [
            'expires_at' => now('UTC')->subMinute(),
        ]);

        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('bookings.0.status', 'expired')
                ->where('bookings.0.status_label', 'Kedaluwarsa'));
    }

    #[TestWith(['customer_other'])]
    public function test_other_customers_bookings_are_not_included(string $case): void
    {
        $other = User::factory()->create(['role' => 'customer']);
        $this->insertBooking($other->id, 'confirmed', 7);

        $this->actingAs($this->customer)->get('/bookings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('bookings', 0));
    }

    public function test_admin_cannot_open_customer_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/bookings')->assertForbidden();
    }
}
