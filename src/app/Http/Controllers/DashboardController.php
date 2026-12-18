<?php

namespace App\Http\Controllers;

use App\Domain\Payment\VerifyPayment;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $today = CarbonImmutable::now('Asia/Jakarta')->toDateString();

        $bookings = Booking::query()
            ->with(['court:id,name', 'customer:id,name'])
            ->where('date', $today)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $courts = Court::active()->orderBy('id')->get(['id', 'name']);

        return Inertia::render('Dashboard', [
            'role' => auth()->user()->role,
            'today' => $today,
            'metrics' => [
                'today' => $bookings->count(),
                'pending_payment' => $bookings->where('status', BookingStatus::PendingPayment)->count(),
                'pending_verification' => $bookings->where('status', BookingStatus::PendingVerification)->count(),
                'confirmed' => $bookings->where('status', BookingStatus::Confirmed)->count(),
            ],
            'revenue' => (int) Payment::query()
                ->where('status', VerifyPayment::VERIFIED)
                ->whereHas('booking', fn ($query) => $query->where('date', $today))
                ->sum('amount'),
            'courts' => $courts->map(fn (Court $court): array => [
                'id' => $court->id,
                'name' => $court->name,
                'bookings' => $bookings
                    ->where('court_id', $court->id)
                    ->map(fn (Booking $booking): array => [
                        'id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer' => $booking->customer->name,
                        'start_time' => substr($booking->start_time, 0, 5),
                        'end_time' => substr($booking->end_time, 0, 5),
                        'status' => $booking->status->value,
                        'status_label' => $booking->status->label(),
                    ])
                    ->values(),
            ]),
        ]);
    }
}
