<?php

namespace Tests\Feature;

use App\Domain\Booking\ReserveSlot;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentInstructionsTest extends TestCase
{
    use DatabaseTransactions;

    private const ACCOUNT = ['bank' => 'Bank Uji', 'number' => '0001234567', 'holder' => 'Icon Futsal Uji'];

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        config(['payment' => self::ACCOUNT]);
        $this->seed(CourtSeeder::class);
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->booking = app(ReserveSlot::class)->handle(
            Court::where('name', 'Lapangan 1')->sole()->id, $owner->id, '2030-01-07', '07:00', 2
        );
    }

    public function test_owner_sees_saved_amounts_and_reloading_preserves_deadline(): void
    {
        $deadline = now()->addMinutes(10)->toIso8601String();
        $this->booking->court->update(['weekday_rate' => 120_000]);

        foreach ([0, 4] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->get(route('bookings.show', $this->booking))->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('BookingDetail')
                    ->where('booking.booking_code', $this->booking->booking_code)
                    ->where('booking.total_amount', 160_000)
                    ->where('booking.dp_amount', 48_000)
                    ->where('booking.balance', 112_000)
                    ->where('booking.expires_at', $deadline)
                    ->where('serverTime', now()->getTimestampMs())
                    ->where('account', self::ACCOUNT));
        }
    }

    #[TestWith(['bank'])]
    #[TestWith(['number'])]
    #[TestWith(['holder'])]
    public function test_an_incomplete_account_is_withheld(string $field): void
    {
        config(["payment.$field" => '  ']);
        $this->get(route('bookings.show', $this->booking))->assertInertia(fn (Assert $page) => $page
            ->where('booking.status', 'pending_payment')->where('account', null));
    }

    public function test_payment_closes_at_the_deadline_before_the_scheduled_sweep(): void
    {
        $this->travel(10)->minutes();
        $this->get(route('bookings.show', $this->booking))->assertInertia(fn (Assert $page) => $page
            ->where('booking.status', 'expired')->where('account', null));
    }

    #[TestWith(['pending_verification'])]
    #[TestWith(['expired'])]
    #[TestWith(['confirmed'])]
    #[TestWith(['cancelled'])]
    public function test_other_statuses_do_not_show_payment_instructions(string $status): void
    {
        $this->booking->update(['status' => BookingStatus::from($status)]);
        $this->travel(11)->minutes();
        $this->get(route('bookings.show', $this->booking))->assertInertia(fn (Assert $page) => $page
            ->where('booking.status', $status)->where('account', null));
    }

    public function test_only_the_owner_receives_the_transfer_account(): void
    {
        $url = route('bookings.show', $this->booking);
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get($url)
            ->assertOk()->assertInertia(fn (Assert $page) => $page->where('account', null));
    }
}
