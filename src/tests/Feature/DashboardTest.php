<?php

namespace Tests\Feature;

use App\Domain\Payment\VerifyPayment;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $customer;

    private int $courtOne;

    private int $courtTwo;

    private int $courtThree;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // 2030-01-01 02:30 UTC is 2030-01-01 09:30 WIB.
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        $this->seed(CourtSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer', 'name' => 'Budi Pelanggan']);
        $this->courtOne = Court::where('name', 'Lapangan 1')->sole()->id;
        $this->courtTwo = Court::where('name', 'Lapangan 2')->sole()->id;
        $this->courtThree = Court::where('name', 'Lapangan 3')->sole()->id;
    }

    private function insertBooking(int $courtId, string $status, string $start, string $date = '2030-01-01'): int
    {
        $startTime = $start.':00';
        $endTime = sprintf('%02d:00:00', (int) $start + 1);

        return DB::table('bookings')->insertGetId([
            'booking_code' => 'IF-DASH-'.$courtId.'-'.$start,
            'court_id' => $courtId,
            'customer_id' => $this->customer->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'period' => '['.$date.' '.$startTime.','.$date.' '.$endTime.')',
            'duration' => 1,
            'hourly_rate' => 80_000,
            'total_amount' => 80_000,
            'dp_amount' => 24_000,
            'status' => $status,
            'expires_at' => now('UTC')->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertPayment(int $bookingId, int $amount, string $status): void
    {
        Payment::create([
            'booking_id' => $bookingId,
            'type' => 'dp',
            'amount' => $amount,
            'status' => $status,
            'proof_path' => 'payment-proofs/'.$bookingId.'/proof.jpg',
            'proof_name' => 'bukti.jpg',
            'proof_mime' => 'image/jpeg',
            'proof_size' => 1000,
        ]);
    }

    public function test_guest_and_customer_cannot_open_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->actingAs($this->customer)->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_counts_today_in_wib_and_shows_three_court_schedule(): void
    {
        $pendingPayment = $this->insertBooking($this->courtOne, 'pending_payment', '07');
        $pendingVerification = $this->insertBooking($this->courtTwo, 'pending_verification', '08');
        $confirmed = $this->insertBooking($this->courtThree, 'confirmed', '09');
        $tomorrow = $this->insertBooking($this->courtOne, 'confirmed', '10', '2030-01-02');

        $this->insertPayment($confirmed, 24_000, VerifyPayment::VERIFIED);
        $this->insertPayment($tomorrow, 30_000, VerifyPayment::VERIFIED);
        $this->insertPayment($pendingVerification, 24_000, VerifyPayment::PENDING);
        $this->insertPayment($pendingPayment, 24_000, VerifyPayment::REJECTED);

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'admin')
                ->where('today', '2030-01-01')
                ->where('metrics.today', 3)
                ->where('metrics.pending_payment', 1)
                ->where('metrics.pending_verification', 1)
                ->where('metrics.confirmed', 1)
                ->where('revenue', 24_000)
                ->has('courts', 3)
                ->where('courts.0.name', 'Lapangan 1')
                ->has('courts.0.bookings', 1)
                ->where('courts.0.bookings.0.start_time', '07:00')
                ->where('courts.0.bookings.0.end_time', '08:00')
                ->where('courts.0.bookings.0.status', 'pending_payment')
                ->where('courts.0.bookings.0.status_label', 'Menunggu bayar')
                ->where('courts.0.bookings.0.customer', 'Budi Pelanggan')
                ->where('courts.1.name', 'Lapangan 2')
                ->where('courts.1.bookings.0.status', 'pending_verification')
                ->where('courts.2.name', 'Lapangan 3')
                ->where('courts.2.bookings.0.status', 'confirmed'));
    }

    public function test_day_without_bookings_shows_zeroes_and_empty_schedule(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.today', 0)
                ->where('metrics.pending_payment', 0)
                ->where('metrics.pending_verification', 0)
                ->where('metrics.confirmed', 0)
                ->where('revenue', 0)
                ->has('courts', 3)
                ->has('courts.0.bookings', 0)
                ->has('courts.1.bookings', 0)
                ->has('courts.2.bookings', 0));
    }
}
