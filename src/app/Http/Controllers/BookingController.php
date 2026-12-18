<?php

namespace App\Http\Controllers;

use App\Domain\Booking\ManageBooking;
use App\Domain\Booking\ReserveSlot;
use App\Domain\Booking\SlotUnavailable;
use App\Enums\BookingStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        if ($request->expectsJson()) {
            return response()->json($this->present($booking), 201);
        }

        return to_route('bookings.show', $booking);
    }

    public function cancel(Request $request, Booking $booking, ManageBooking $manage): RedirectResponse
    {
        abort_unless($request->user()->id === $booking->customer_id, 403);
        $request->validate(['confirmed' => 'accepted']);
        $manage->changeStatus($booking->id, BookingStatus::Cancelled, true);

        return back();
    }

    public function index(Request $request): Response
    {
        $now = now();
        $bookings = Booking::query()
            ->with('court:id,name')
            ->where('customer_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(function (Booking $booking) use ($now): array {
                $details = $this->present($booking) + ['court' => $booking->court->name];
                if ($booking->status === BookingStatus::PendingPayment
                    && (! $booking->expires_at || ! $booking->expires_at->isAfter($now))) {
                    $details['status'] = BookingStatus::Expired->value;
                    $details['status_label'] = BookingStatus::Expired->label();
                }

                return $details;
            });

        return Inertia::render('BookingHistory', [
            'role' => $request->user()->role,
            'bookings' => $bookings,
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        abort_unless(
            $request->user()->role === 'admin' || $booking->customer_id === $request->user()->id,
            403,
        );

        $now = now();
        $details = $this->present($booking) + ['court' => $booking->court->name];
        $account = null;
        if ($booking->status === BookingStatus::PendingPayment) {
            if (! $booking->expires_at?->isAfter($now)) {
                // The scheduled sweep may not have run yet.
                $details['status'] = BookingStatus::Expired->value;
                $details['status_label'] = BookingStatus::Expired->label();
            } elseif ($request->user()->id === $booking->customer_id) {
                $account = $this->transferAccount();
            }
        }

        return Inertia::render('BookingDetail', [
            'role' => $request->user()->role,
            'booking' => $details,
            'serverTime' => $now->getTimestampMs(),
            'account' => $account,
        ]);
    }

    /** @return array{bank: string, number: string, holder: string}|null */
    private function transferAccount(): ?array
    {
        $bank = config('payment.bank');
        $number = config('payment.number');
        $holder = config('payment.holder');

        foreach ([$bank, $number, $holder] as $value) {
            if (! is_string($value) || blank($value)) {
                return null;
            }
        }

        return compact('bank', 'number', 'holder');
    }

    /** @return array<string, mixed> */
    private function present(Booking $booking): array
    {
        return [
            'id' => $booking->id,
            'reschedule' => $booking->reschedule,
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
            'status_label' => $booking->status->label(),
            'expires_at' => $booking->expires_at?->toIso8601String(),
        ];
    }
}
