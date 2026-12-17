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
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $customer;

    private Booking $booking;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        $this->seed(CourtSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer', 'name' => 'Budi Pelanggan', 'phone' => '08123456789']);

        $courtId = Court::where('name', 'Lapangan 1')->sole()->id;
        $bookingId = DB::table('bookings')->insertGetId([
            'booking_code' => 'IF-TEST-001',
            'court_id' => $courtId,
            'customer_id' => $this->customer->id,
            'date' => '2030-01-07',
            'start_time' => '07:00:00',
            'end_time' => '09:00:00',
            'period' => '[2030-01-07 07:00:00,2030-01-07 09:00:00)',
            'duration' => 2,
            'hourly_rate' => 80_000,
            'total_amount' => 160_000,
            'dp_amount' => 48_000,
            'status' => 'pending_verification',
            'expires_at' => now('UTC')->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->booking = Booking::findOrFail($bookingId);

        Storage::disk('local')->put('payment-proofs/'.$bookingId.'/proof.jpg', 'fake-jpeg-content');
        $this->payment = Payment::create([
            'booking_id' => $bookingId,
            'type' => 'dp',
            'amount' => 48_000,
            'status' => VerifyPayment::PENDING,
            'proof_path' => 'payment-proofs/'.$bookingId.'/proof.jpg',
            'proof_name' => 'bukti.jpg',
            'proof_mime' => 'image/jpeg',
            'proof_size' => 1000,
        ]);
        $this->payment->histories()->create([
            'status' => 'pending_verification',
            'note' => 'Bukti transfer DP diunggah pelanggan.',
        ]);
    }

    public function test_guest_and_customer_cannot_open_queue_or_decide(): void
    {
        $this->get(route('payments.verification.index'))->assertRedirectToRoute('login');
        $this->post(route('payments.approve', $this->payment))->assertRedirectToRoute('login');
        $this->get(route('payments.proof', $this->payment))->assertRedirectToRoute('login');

        $this->actingAs($this->customer)->get(route('payments.verification.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('payments.proof', $this->payment))->assertForbidden();
        $this->actingAs($this->customer)->post(route('payments.approve', $this->payment))->assertForbidden();
        $this->actingAs($this->customer)->post(route('payments.reject', $this->payment))->assertForbidden();

        $this->assertSame('pending_verification', $this->payment->fresh()->status);
        $this->assertSame('pending_verification', $this->booking->fresh()->status->value);
    }

    public function test_admin_sees_only_bookings_waiting_for_verification_with_booking_and_proof_details(): void
    {
        $other = User::factory()->create(['role' => 'customer']);
        $courtId = $this->booking->court_id;
        $reviewedBooking = DB::table('bookings')->insertGetId([
            'booking_code' => 'IF-TEST-002',
            'court_id' => $courtId,
            'customer_id' => $other->id,
            'date' => '2030-01-07',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'period' => '[2030-01-07 10:00:00,2030-01-07 11:00:00)',
            'duration' => 1,
            'hourly_rate' => 80_000,
            'total_amount' => 80_000,
            'dp_amount' => 24_000,
            'status' => 'confirmed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Payment::create([
            'booking_id' => $reviewedBooking,
            'type' => 'dp',
            'amount' => 24_000,
            'status' => VerifyPayment::VERIFIED,
            'proof_path' => 'payment-proofs/'.$reviewedBooking.'/proof.jpg',
            'proof_name' => 'lain.jpg',
            'proof_mime' => 'image/jpeg',
            'proof_size' => 1000,
        ]);

        $this->actingAs($this->admin)->get(route('payments.verification.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PaymentVerification')
                ->where('role', 'admin')
                ->has('payments', 1)
                ->where('payments.0.id', $this->payment->id)
                ->where('payments.0.amount', 48_000)
                ->where('payments.0.proof_name', 'bukti.jpg')
                ->where('payments.0.proof_mime', 'image/jpeg')
                ->where('payments.0.proof_url', route('payments.proof', $this->payment))
                ->where('payments.0.booking.booking_code', 'IF-TEST-001')
                ->where('payments.0.booking.customer', 'Budi Pelanggan')
                ->where('payments.0.booking.phone', '08123456789')
                ->where('payments.0.booking.court', 'Lapangan 1')
                ->where('payments.0.booking.date', '2030-01-07')
                ->where('payments.0.booking.start_time', '07:00')
                ->where('payments.0.booking.end_time', '09:00')
                ->where('payments.0.booking.duration', 2)
                ->where('payments.0.booking.total_amount', 160_000)
                ->where('payments.0.booking.dp_amount', 48_000)
                ->where('payments.0.booking.balance', 112_000)
                ->where('payments.0.booking.status', 'pending_verification')
                ->where('payments.0.booking.status_label', 'Menunggu verifikasi')
                ->has('payments.0.histories', 1));
    }

    public function test_admin_can_open_private_proof_but_missing_file_returns_404(): void
    {
        $response = $this->actingAs($this->admin)->get(route('payments.proof', $this->payment));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('fake-jpeg-content', $response->streamedContent());

        Storage::disk('local')->delete($this->payment->proof_path);
        $this->actingAs($this->admin)->get(route('payments.proof', $this->payment))->assertNotFound();
    }

    public function test_approval_confirms_booking_records_dp_once_and_is_idempotent(): void
    {
        $this->actingAs($this->admin)->post(route('payments.approve', $this->payment))
            ->assertRedirect(route('payments.verification.index'));

        $this->assertSame('confirmed', $this->booking->fresh()->status->value);
        $this->assertSame(VerifyPayment::VERIFIED, $this->payment->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(48_000, Payment::sole()->amount);
        $this->assertDatabaseHas('payment_histories', [
            'payment_id' => $this->payment->id,
            'admin_id' => $this->admin->id,
            'status' => VerifyPayment::VERIFIED,
        ]);
        $this->assertDatabaseCount('payment_histories', 2);

        $this->getJson('/booking/availability?'.http_build_query([
            'court_id' => $this->booking->court_id,
            'date' => '2030-01-07',
        ]))->assertOk()->assertExactJson(['booked' => ['07:00', '08:00']]);

        $updatedAt = $this->payment->fresh()->updated_at;
        $this->travel(1)->minutes();

        $this->actingAs($this->admin)->post(route('payments.approve', $this->payment))
            ->assertRedirect(route('payments.verification.index'));
        $this->actingAs($this->admin)->post(route('payments.reject', $this->payment))
            ->assertRedirect(route('payments.verification.index'));

        $this->assertSame('confirmed', $this->booking->fresh()->status->value);
        $this->assertSame(VerifyPayment::VERIFIED, $this->payment->fresh()->status);
        $this->assertTrue($updatedAt->equalTo($this->payment->fresh()->updated_at));
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('payment_histories', 2);
    }

    public function test_rejection_cancels_booking_releases_slot_and_is_idempotent(): void
    {
        $this->actingAs($this->admin)->post(route('payments.reject', $this->payment))
            ->assertRedirect(route('payments.verification.index'));

        $this->assertSame('cancelled', $this->booking->fresh()->status->value);
        $this->assertSame(VerifyPayment::REJECTED, $this->payment->fresh()->status);
        $this->assertDatabaseHas('payment_histories', [
            'payment_id' => $this->payment->id,
            'admin_id' => $this->admin->id,
            'status' => VerifyPayment::REJECTED,
        ]);
        $this->assertDatabaseCount('payment_histories', 2);
        $this->getJson('/booking/availability?'.http_build_query([
            'court_id' => $this->booking->court_id,
            'date' => '2030-01-07',
        ]))->assertOk()->assertExactJson(['booked' => []]);

        $updatedAt = $this->payment->fresh()->updated_at;
        $this->travel(1)->minutes();

        $this->actingAs($this->admin)->post(route('payments.reject', $this->payment))
            ->assertRedirect(route('payments.verification.index'));
        $this->actingAs($this->admin)->post(route('payments.approve', $this->payment))
            ->assertRedirect(route('payments.verification.index'));

        $this->assertSame('cancelled', $this->booking->fresh()->status->value);
        $this->assertSame(VerifyPayment::REJECTED, $this->payment->fresh()->status);
        $this->assertTrue($updatedAt->equalTo($this->payment->fresh()->updated_at));
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('payment_histories', 2);
    }

    public function test_payment_for_booking_not_waiting_for_verification_is_left_unchanged(): void
    {
        $this->booking->update(['status' => 'cancelled']);

        $this->actingAs($this->admin)->post(route('payments.approve', $this->payment))
            ->assertRedirect(route('payments.verification.index'));

        $this->assertSame('cancelled', $this->booking->fresh()->status->value);
        $this->assertSame(VerifyPayment::PENDING, $this->payment->fresh()->status);
        $this->assertDatabaseCount('payment_histories', 1);
    }
}
