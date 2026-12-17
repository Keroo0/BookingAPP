<?php

namespace App\Http\Controllers;

use App\Domain\Booking\ReserveSlot;
use App\Domain\Booking\SlotUnavailable;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, ReserveSlot $reserveSlot): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $customerId = $request->user()->role === 'admin'
            ? (int) $data['customer_id']
            : $request->user()->id;

        try {
            $booking = $reserveSlot->handle(
                (int) $data['court_id'],
                $customerId,
                $data['date'],
                $data['start_time'],
                (int) $data['duration'],
            );
        } catch (SlotUnavailable $exception) {
            throw ValidationException::withMessages(['start_time' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json($this->present($booking), 201);
        }

        return to_route('bookings.show', $booking);
    }

    public function show(Request $request, Booking $booking): Response
    {
        abort_unless(
            $request->user()->role === 'admin' || $booking->customer_id === $request->user()->id,
            403,
        );

        return Inertia::render('BookingDetail', [
            'role' => $request->user()->role,
            'booking' => $this->present($booking) + ['court' => $booking->court->name],
        ]);
    }

    /** @return array<string, mixed> */
    private function present(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'court_id' => $booking->court_id,
            'customer_id' => $booking->customer_id,
            'date' => $booking->date,
            'start_time' => substr($booking->start_time, 0, 5),
            'end_time' => substr($booking->end_time, 0, 5),
            'duration' => $booking->duration,
            'hourly_rate' => $booking->hourly_rate,
            'total_amount' => $booking->total_amount,
            'dp_amount' => $booking->dp_amount,
            'balance' => $booking->total_amount - $booking->dp_amount,
            'status' => $booking->status->value,
            'expires_at' => $booking->expires_at->toIso8601String(),
        ];
    }
}
