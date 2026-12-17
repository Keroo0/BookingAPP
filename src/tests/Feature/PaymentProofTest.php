<?php

namespace Tests\Feature;

use App\Domain\Booking\ReserveSlot;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        config(['payment' => ['bank' => 'Bank Uji', 'number' => '0001234567', 'holder' => 'Icon Futsal Uji']]);
        $this->seed(CourtSeeder::class);
        $this->owner = User::factory()->create(['role' => 'customer']);
        $this->actingAs($this->owner);
        $this->booking = app(ReserveSlot::class)->handle(
            Court::where('name', 'Lapangan 1')->sole()->id,
            $this->owner->id,
            '2030-01-07',
            '07:00',
            2,
        );
    }

    private function proof(string $name = 'bukti.pdf', int $kilobytes = 100): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
    }

    private function upload(UploadedFile $file, array $data = [])
    {
        return $this->post(route('bookings.proof.store', $this->booking), ['proof' => $file] + $data);
    }

    public function test_owner_uploads_valid_proof_before_deadline_and_slot_stays_held(): void
    {
        $deadline = $this->booking->expires_at->toIso8601String();

        $this->upload($this->proof(), ['amount' => 1])->assertRedirect(route('bookings.show', $this->booking));

        $this->booking->refresh();
        $this->assertSame(BookingStatus::PendingVerification, $this->booking->status);
        $this->assertSame($deadline, $this->booking->expires_at->toIso8601String());

        $payment = Payment::sole();
        $this->assertSame($this->booking->id, $payment->booking_id);
        $this->assertSame('dp', $payment->type);
        $this->assertSame(48_000, $payment->amount);
        $this->assertSame('pending_verification', $payment->status);
        $this->assertSame('bukti.pdf', $payment->proof_name);
        $this->assertSame('application/pdf', $payment->proof_mime);
        $this->assertGreaterThan(0, $payment->proof_size);
        $this->assertStringStartsWith('payment-proofs/'.$this->booking->id.'/', $payment->proof_path);
        $this->assertNotSame('bukti.pdf', basename($payment->proof_path));
        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);
        $this->assertDatabaseHas('payment_histories', [
            'payment_id' => $payment->id,
            'status' => 'pending_verification',
        ]);

        $this->getJson('/booking/availability?'.http_build_query([
            'court_id' => $this->booking->court_id,
            'date' => '2030-01-07',
        ]))->assertOk()->assertExactJson(['booked' => ['07:00', '08:00']]);

        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($other)->postJson('/bookings', [
            'court_id' => $this->booking->court_id,
            'date' => '2030-01-07',
            'start_time' => '07:00',
            'duration' => 1,
        ])->assertConflict();

        $this->travel(11)->minutes();
        $this->artisan('bookings:sweep-expired')->assertSuccessful();
        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'status' => 'pending_verification']);
    }

    public function test_image_proof_is_accepted(): void
    {
        $this->upload(UploadedFile::fake()->create('bukti.jpg', 120, 'image/jpeg'))
            ->assertRedirect(route('bookings.show', $this->booking));

        $this->assertDatabaseHas('bookings', ['id' => $this->booking->id, 'status' => 'pending_verification']);
        $this->assertDatabaseHas('payments', ['proof_mime' => 'image/jpeg']);
    }

    #[TestWith(['bukti.txt', 'text/plain', 100])]
    #[TestWith(['bukti.svg', 'image/svg+xml', 100])]
    #[TestWith(['bukti.pdf', 'application/pdf', 3000])]
    public function test_invalid_file_is_rejected_and_can_be_retried(string $name, string $mime, int $kilobytes): void
    {
        $this->upload(UploadedFile::fake()->create($name, $kilobytes, $mime))->assertSessionHasErrors('proof');

        $this->assertSame(BookingStatus::PendingPayment, $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->upload($this->proof())->assertRedirect(route('bookings.show', $this->booking));

        $this->assertSame(BookingStatus::PendingVerification, $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_missing_file_is_rejected_without_changing_booking(): void
    {
        $this->post(route('bookings.proof.store', $this->booking), [])->assertSessionHasErrors('proof');

        $this->assertSame(BookingStatus::PendingPayment, $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_late_upload_is_rejected_and_expires_the_booking(): void
    {
        $this->travel(10)->minutes();

        $this->upload($this->proof())->assertSessionHasErrors('proof');

        $this->assertSame(BookingStatus::Expired, $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_histories', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    #[TestWith(['pending_verification'])]
    #[TestWith(['confirmed'])]
    #[TestWith(['cancelled'])]
    #[TestWith(['expired'])]
    public function test_other_booking_statuses_do_not_accept_proof(string $status): void
    {
        $this->booking->update(['status' => BookingStatus::from($status)]);

        $this->upload($this->proof())->assertSessionHasErrors('proof');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_other_users_cannot_upload_proof(): void
    {
        $other = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($other)->upload($this->proof())->assertForbidden();
        $this->actingAs($admin)->upload($this->proof())->assertForbidden();

        $this->assertSame(BookingStatus::PendingPayment, $this->booking->fresh()->status);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_guest_is_redirected_to_login_for_upload(): void
    {
        auth()->logout();

        $this->upload($this->proof())->assertRedirectToRoute('login');
        $this->assertDatabaseCount('payments', 0);
    }
}
