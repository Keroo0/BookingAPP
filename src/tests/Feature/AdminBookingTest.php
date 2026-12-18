<?php

namespace Tests\Feature;

use App\Domain\Payment\VerifyPayment;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBookingTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $customer;

    private int $courtId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        $this->seed(CourtSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create([
            'role' => 'customer', 'name' => 'Budi Pelanggan', 'phone' => '08123456789', 'email' => 'budi@example.test',
        ]);
        $this->courtId = Court::where('name', 'Lapangan 1')->sole()->id;
    }

    /** @param array<string, mixed> $overrides */
    private function insertBooking(string $status, string $code, int $hour = 7, array $overrides = []): int
    {
        $date = $overrides['date'] ?? '2030-01-07';
        $start = sprintf('%02d:00:00', $hour);
        $end = sprintf('%02d:00:00', $hour + 2);

        return DB::table('bookings')->insertGetId($overrides + [
            'booking_code' => $code,
            'court_id' => $this->courtId,
            'customer_id' => $this->customer->id,
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'period' => '['.$date.' '.$start.','.$date.' '.$end.')',
            'duration' => 2,
            'hourly_rate' => 80_000,
            'total_amount' => 160_000,
            'dp_amount' => 48_000,
            'status' => $status,
            'expires_at' => now('UTC')->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertPayment(int $bookingId, string $type, int $amount, string $status): int
    {
        return Payment::create([
            'booking_id' => $bookingId,
            'type' => $type,
            'amount' => $amount,
            'status' => $status,
            'proof_path' => $type === 'dp' ? 'payment-proofs/'.$bookingId.'/proof.jpg' : null,
            'proof_name' => $type === 'dp' ? 'bukti.jpg' : null,
            'proof_mime' => $type === 'dp' ? 'image/jpeg' : null,
            'proof_size' => $type === 'dp' ? 1000 : null,
        ])->id;
    }

    private function confirmedBooking(string $code = 'IF-ADM-001'): int
    {
        $id = $this->insertBooking('confirmed', $code, 9);
        $this->insertPayment($id, 'dp', 48_000, VerifyPayment::VERIFIED);

        return $id;
    }

    public function test_guest_and_customer_cannot_access_admin_booking_routes(): void
    {
        $id = $this->confirmedBooking();

        $this->get(route('admin.bookings.index'))->assertRedirectToRoute('login');
        $this->get(route('admin.bookings.show', $id))->assertRedirectToRoute('login');

        foreach ([$this->customer] as $user) {
            $this->actingAs($user)->get(route('admin.bookings.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.bookings.show', $id))->assertForbidden();
            $this->actingAs($user)->patch(route('admin.bookings.status', $id), ['status' => 'cancelled'])->assertForbidden();
            $this->actingAs($user)->post(route('admin.bookings.settlement', $id))->assertForbidden();
        }

        $this->assertSame('confirmed', Booking::findOrFail($id)->status->value);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_index_filters_by_status_date_and_search_with_customer_data(): void
    {
        $matching = $this->insertBooking('pending_verification', 'IF-ADM-101', 7);
        $this->insertBooking('confirmed', 'IF-ADM-102', 9);
        $this->insertBooking('pending_verification', 'IF-ADM-103', 11, ['date' => '2030-01-08']);
        $other = User::factory()->create(['role' => 'customer', 'name' => 'Siti Lain', 'phone' => '089999']);
        $this->insertBooking('pending_verification', 'IF-ADM-104', 13, ['customer_id' => $other->id]);

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['status' => 'pending_verification']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminBookings')
                ->where('role', 'admin')
                ->has('bookings', 3)
                ->has('statuses', 8)
                ->where('filters.status', 'pending_verification'));

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['status' => 'pending_verification', 'date' => '2030-01-07']))
            ->assertInertia(fn (Assert $page) => $page->has('bookings', 2));

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['search' => 'IF-ADM-101']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('bookings', 1)
                ->where('bookings.0.id', $matching)
                ->where('bookings.0.booking_code', 'IF-ADM-101')
                ->where('bookings.0.customer.name', 'Budi Pelanggan')
                ->where('bookings.0.customer.phone', '08123456789')
                ->where('bookings.0.customer.email', 'budi@example.test')
                ->where('bookings.0.status', 'pending_verification')
                ->where('bookings.0.status_label', 'Menunggu verifikasi')
                ->where('bookings.0.balance', 112_000)
                ->where('bookings.0.settled', false));

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['search' => 'budi']))
            ->assertInertia(fn (Assert $page) => $page->has('bookings', 3));

        $this->actingAs($this->admin)->get(route('admin.bookings.index', ['search' => '0899']))
            ->assertInertia(fn (Assert $page) => $page->has('bookings', 1));
    }

    public function test_detail_shows_customer_payments_and_history(): void
    {
        $id = $this->confirmedBooking();
        $payment = Payment::where('booking_id', $id)->sole();
        $payment->histories()->create(['admin_id' => $this->admin->id, 'status' => 'verified', 'note' => 'DP diverifikasi.']);

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AdminBookingDetail')
                ->where('booking.customer.name', 'Budi Pelanggan')
                ->where('booking.customer.phone', '08123456789')
                ->where('booking.customer.email', 'budi@example.test')
                ->where('booking.dp_status', 'verified')
                ->where('booking.settled', false)
                ->has('booking.payments', 1)
                ->where('booking.payments.0.type', 'dp')
                ->has('booking.payments.0.histories', 1));
    }

    public function test_admin_cannot_set_confirmed_or_verification_statuses_manually(): void
    {
        $pendingPayment = $this->insertBooking('pending_payment', 'IF-ADM-201', 7);
        $pendingVerification = $this->insertBooking('pending_verification', 'IF-ADM-202', 9);

        foreach ([[$pendingPayment, 'pending_payment'], [$pendingVerification, 'pending_verification']] as [$id, $current]) {
            foreach (['confirmed', 'pending_verification', 'pending_payment', 'expired', 'reschedule_requested'] as $target) {
                if ($target === $current) {
                    continue;
                }
                $this->actingAs($this->admin)
                    ->patch(route('admin.bookings.status', $id), ['status' => $target])
                    ->assertSessionHasErrors('status');
            }
        }

        $this->assertSame('pending_payment', Booking::findOrFail($pendingPayment)->status->value);
        $this->assertSame('pending_verification', Booking::findOrFail($pendingVerification)->status->value);
    }

    public function test_admin_can_cancel_booking_and_slot_is_released(): void
    {
        $id = $this->insertBooking('pending_verification', 'IF-ADM-301', 7);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $id), ['status' => 'cancelled'])
            ->assertSessionHasNoErrors();

        $this->assertSame('cancelled', Booking::findOrFail($id)->status->value);
        $this->getJson('/booking/availability?'.http_build_query(['court_id' => $this->courtId, 'date' => '2030-01-07']))
            ->assertOk()
            ->assertExactJson(['booked' => []]);
    }

    public function test_repeated_same_status_change_is_a_no_op(): void
    {
        $id = $this->insertBooking('cancelled', 'IF-ADM-302', 7);
        $updatedAt = Booking::findOrFail($id)->updated_at;

        $this->travel(1)->minutes();
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $id), ['status' => 'cancelled'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($updatedAt->equalTo(Booking::findOrFail($id)->updated_at));
    }

    public function test_settlement_requires_verified_dp_and_records_once(): void
    {
        $pending = $this->insertBooking('pending_verification', 'IF-ADM-401', 7);
        $this->actingAs($this->admin)
            ->post(route('admin.bookings.settlement', $pending))
            ->assertSessionHasErrors('settlement');
        $this->assertSame(0, Payment::where('booking_id', $pending)->where('type', 'settlement')->count());

        $id = $this->confirmedBooking('IF-ADM-402');

        $this->actingAs($this->admin)->post(route('admin.bookings.settlement', $id))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'booking_id' => $id,
            'type' => 'settlement',
            'amount' => 112_000,
            'status' => VerifyPayment::VERIFIED,
        ]);
        $settlement = Payment::where('booking_id', $id)->where('type', 'settlement')->sole();
        $this->assertDatabaseHas('payment_histories', [
            'payment_id' => $settlement->id,
            'admin_id' => $this->admin->id,
            'status' => VerifyPayment::VERIFIED,
        ]);

        $this->travel(1)->minutes();
        $this->actingAs($this->admin)->post(route('admin.bookings.settlement', $id))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Payment::where('booking_id', $id)->where('type', 'settlement')->count());
        $this->assertSame(2, Payment::where('booking_id', $id)->count());
        $this->assertTrue($settlement->updated_at->equalTo($settlement->fresh()->updated_at));
    }

    public function test_completed_requires_settlement_then_cannot_be_cancelled(): void
    {
        $id = $this->confirmedBooking('IF-ADM-501');

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $id), ['status' => 'completed'])
            ->assertSessionHasErrors('status');
        $this->assertSame('confirmed', Booking::findOrFail($id)->status->value);

        $this->actingAs($this->admin)->post(route('admin.bookings.settlement', $id));
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $id), ['status' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->assertSame('completed', Booking::findOrFail($id)->status->value);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $id), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertSame('completed', Booking::findOrFail($id)->status->value);
    }

    public function test_admin_can_mark_confirmed_booking_as_no_show_only(): void
    {
        $confirmed = $this->confirmedBooking('IF-ADM-601');
        $pending = $this->insertBooking('pending_verification', 'IF-ADM-602', 11);

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $pending), ['status' => 'no_show'])
            ->assertSessionHasErrors('status');

        $this->travelTo(now('UTC')->setDate(2030, 1, 7)->setTime(2, 30, 0));
        $this->patch(route('admin.bookings.status', $confirmed), ['status' => 'no_show'])->assertSessionHasErrors('status');
        $this->travel(1)->seconds();
        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $confirmed), ['status' => 'no_show'])
            ->assertSessionHasNoErrors();
        $this->assertSame('no_show', Booking::findOrFail($confirmed)->status->value);
    }

    public function test_booking_page_for_admin_lists_customers_for_on_behalf_booking(): void
    {
        $this->actingAs($this->admin)
            ->get('/booking?court='.$this->courtId)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Booking')
                ->has('customers', 1)
                ->where('customers.0.name', 'Budi Pelanggan'));

        $this->actingAs($this->customer)
            ->get('/booking?court='.$this->courtId)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('customers', 0));
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', ['status' => 'bogus']))
            ->assertSessionHasErrors('status');
    }
}
