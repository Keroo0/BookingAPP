<?php

namespace Tests\Feature;

use App\Domain\Booking\ManageBooking;
use App\Domain\Booking\ReserveSlot;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Database\Seeders\CourtSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class BookingOperationsTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private User $customer;

    private int $court;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now('UTC')->setDate(2030, 1, 1)->setTime(2, 30));
        $this->seed(CourtSeeder::class);
        $this->court = Court::where('name', 'Lapangan 1')->sole()->id;
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    private function reserve(): Booking
    {
        return app(ReserveSlot::class)->handle($this->court, $this->customer->id, '2030-01-07', '07:00', 2);
    }

    public function test_blocks_are_exclusive_and_reversible(): void
    {
        $url = '/admin/schedule/'.$this->court;
        $data = ['date' => '2030-01-07', 'start_time' => '08:00', 'blocked' => true];
        $this->actingAs($this->customer)->put($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->put($url, $data)->assertSessionHasNoErrors();
        $this->getJson('/booking/availability?date=2030-01-07&court_id='.$this->court)->assertJsonPath('booked', ['08:00']);
        $this->actingAs($this->customer)->postJson('/bookings', ['court_id' => $this->court, 'date' => $data['date'], 'start_time' => '07:00', 'duration' => 2])->assertConflict();
        $this->actingAs($this->admin)->put($url, ['blocked' => false] + $data)->assertSessionHasNoErrors();
        $this->reserve();
        $this->put($url, $data)->assertSessionHasErrors('start_time');
    }

    public function test_rate_changes_only_apply_to_new_bookings(): void
    {
        $old = $this->reserve();
        $this->actingAs($this->admin);
        foreach ([0, -1000, 81500] as $bad) {
            $this->put('/admin/rates', ['weekday_rate' => $bad, 'weekend_rate' => 100000])->assertSessionHasErrors('weekday_rate');
        }
        $this->put('/admin/rates', ['weekday_rate' => 90000, 'weekend_rate' => 110000])->assertSessionHasNoErrors();
        $this->assertSame(160000, $old->fresh()->total_amount);
        $this->assertSame(180000, app(ReserveSlot::class)->handle($this->court, $this->customer->id, '2030-01-08', '07:00', 2)->total_amount);
    }

    public function test_only_admin_can_search_customers_and_view_isolated_history(): void
    {
        $this->actingAs($this->customer)->get('/admin/customers')->assertForbidden();
        $booking = $this->reserve();
        $other = User::factory()->create(['role' => 'customer']);
        app(ReserveSlot::class)->handle($this->court, $other->id, '2030-01-08', '07:00', 2);
        $this->actingAs($this->admin)->get('/admin/customers?customer='.$this->customer->id.'&search='.$this->customer->phone)
            ->assertInertia(fn (AssertableInertia $page) => $page->has('customers', 1)->missing('customers.0.password')->has('history', 1)->where('history.0.id', $booking->id));
    }

    private function confirmed(): Booking
    {
        $booking = $this->reserve();
        $booking->update(['status' => 'confirmed']);

        return $booking;
    }

    public function test_request_keeps_original_and_previews_weekend_price(): void
    {
        $booking = $this->confirmed();
        $url = '/bookings/'.$booking->id.'/reschedule';
        $this->actingAs(User::factory()->create(['role' => 'customer']))->post($url)->assertForbidden();
        $this->actingAs($this->customer)->getJson($url.'?date=2030-01-12&start_time=09:00')->assertJsonPath('difference', 40000);
        $data = ['date' => '2030-01-12', 'start_time' => '09:00'];
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'reschedule_requested', 'date' => '2030-01-07']);
        $this->post($url, $data)->assertSessionHasErrors('schedule');
    }

    public function test_approval_moves_period_preserving_deposit(): void
    {
        $booking = $this->confirmed();
        $path = '/bookings/'.$booking->id.'/reschedule';
        $this->actingAs($this->customer)->post($path, ['date' => '2030-01-12', 'start_time' => '09:00'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin'.$path, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'date' => '2030-01-12', 'status' => 'confirmed', 'total_amount' => 200000, 'dp_amount' => 48000]);
        $this->reserve();
    }

    public function test_conflict_preserves_original_and_rejection_consumes_request(): void
    {
        $booking = $this->confirmed();
        $path = '/bookings/'.$booking->id.'/reschedule';
        $data = ['date' => '2030-01-12', 'start_time' => '09:00'];
        $this->actingAs($this->customer)->post($path, $data)->assertSessionHasNoErrors();
        app(ReserveSlot::class)->handle($this->court, $this->customer->id, $data['date'], '10:00', 1);
        $this->actingAs($this->admin)->post('/admin'.$path, ['decision' => 'approved'])->assertSessionHasErrors('schedule');
        $this->assertSame('2030-01-07', $booking->fresh()->date);
        $this->post('/admin'.$path, ['decision' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $booking->fresh()->status->value);
        $this->actingAs($this->customer)->post($path, ['date' => '2030-01-14'] + $data)->assertSessionHasErrors('schedule');
    }

    public function test_lower_rate_keeps_original_charge(): void
    {
        $booking = app(ReserveSlot::class)->handle($this->court, $this->customer->id, '2030-01-12', '09:00', 2);
        $booking->update(['status' => 'confirmed']);
        $path = '/bookings/'.$booking->id.'/reschedule';
        $this->actingAs($this->customer)->post($path, ['date' => '2030-01-14', 'start_time' => '09:00'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/admin'.$path, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'date' => '2030-01-14', 'total_amount' => 200000, 'dp_amount' => 60000]);
    }

    public function test_cancellation_requires_owner_confirmation_and_keeps_dp(): void
    {
        $booking = $this->confirmed();
        $payment = $booking->payments()->create(['type' => 'dp', 'amount' => 48000, 'status' => 'verified']);
        $url = '/bookings/'.$booking->id.'/cancel';
        $this->actingAs(User::factory()->create(['role' => 'customer']))->post($url, ['confirmed' => true])->assertForbidden();
        $this->actingAs($this->customer)->post($url)->assertSessionHasErrors('confirmed');
        $this->assertSame('confirmed', $booking->fresh()->status->value);
        $this->post($url, ['confirmed' => true])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->fresh()->status->value);
        $this->assertSame('verified', $payment->fresh()->status);
        $this->reserve();
    }

    public function test_report_counts_verified_payments_once_for_selected_play_dates(): void
    {
        $booking = app(ReserveSlot::class)->handle($this->court, $this->customer->id, '2030-01-12', '09:00', 2);
        $payment = $booking->payments()->create(['type' => 'dp', 'amount' => 60000, 'status' => 'pending_verification']);
        $url = '/admin/reports?from=2030-01-12&to=2030-01-12';
        $this->actingAs($this->customer)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('summary.revenue', 0)->has('rows', 1));
        $payment->update(['status' => 'verified']);
        $booking->update(['status' => 'confirmed']);
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('summary.revenue', 60000)->where('summary.due', 140000));
        app(ManageBooking::class)->recordSettlement($booking->id, $this->admin->id);
        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page->where('summary.revenue', 200000)->where('summary.due', 0)->where('summary.settlement', 140000));
        $this->get('/admin/reports?from=2030-01-13&to=2030-01-15')->assertInertia(fn (AssertableInertia $page) => $page->has('rows', 0)->where('summary.revenue',0));
    }
}
