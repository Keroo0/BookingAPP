<?php

namespace App\Http\Controllers;

use App\Domain\Booking\ManageBooking;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminBookingController extends Controller
{
    public function customers(Request $request): Response
    {
        $data = $request->validate(['search' => 'nullable|string|max:100', 'customer' => 'nullable|integer']);
        $search = $data['search'] ?? '';
        $customers = User::where('role', 'customer')->select(['id', 'name', 'phone']);
        $selected = isset($data['customer']) ? (clone $customers)->findOrFail($data['customer']) : null;
        $pattern = '%'.addcslashes($search, '%_\\').'%';

        return Inertia::render('Customers', [
            'search' => $search,
            'customers' => $customers->where(fn ($q) => $q->where('name', 'ilike', $pattern)->orWhere('phone', 'ilike', $pattern))->orderBy('name')->get(),
            'selected' => $selected,
            'history' => $selected ? Booking::where('customer_id', $selected->id)->with('court:id,name')->latest('id')->get(['id', 'booking_code', 'court_id', 'date', 'start_time', 'status']) : [],
        ]);
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::enum(BookingStatus::class)],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        $bookings = Booking::query()
            ->with(['court:id,name', 'customer:id,name,phone,email', 'payments:id,booking_id,type,status'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->where('date', $date))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(function ($query) use ($like): void {
                    $query->where('booking_code', 'ilike', $like)
                        ->orWhereHas('customer', fn ($query) => $query
                            ->where('name', 'ilike', $like)
                            ->orWhere('phone', 'ilike', $like));
                });
            })
            ->latest('id')
            ->get()
            ->map(fn (Booking $booking): array => $this->present($booking));

        return Inertia::render('AdminBookings', [
            'role' => $request->user()->role,
            'bookings' => $bookings,
            'filters' => [
                'status' => $filters['status'] ?? '',
                'date' => $filters['date'] ?? '',
                'search' => $search,
            ],
            'statuses' => array_map(
                fn (BookingStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                BookingStatus::cases(),
            ),
            'manualStatuses' => array_map(
                fn (BookingStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                ManageBooking::MANUAL_STATUSES,
            ),
        ]);
    }

    public function show(Request $request, Booking $booking): Response
    {
        $booking->load([
            'court:id,name',
            'customer:id,name,phone,email',
            'payments' => fn ($query) => $query->with('histories')->orderBy('id'),
        ]);

        return Inertia::render('AdminBookingDetail', [
            'role' => $request->user()->role,
            'booking' => $this->present($booking) + [
                'reschedule' => $booking->reschedule,
                'payments' => $booking->payments->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'type' => $payment->type,
                    'amount' => $payment->amount,
                    'status' => $payment->status,
                    'proof_name' => $payment->proof_name,
                    'created_at' => $payment->created_at?->toIso8601String(),
                    'histories' => $payment->histories->sortBy('id')->map(fn ($history): array => [
                        'status' => $history->status,
                        'note' => $history->note,
                        'created_at' => $history->created_at?->toIso8601String(),
                    ])->values(),
                ]),
            ],
            'statuses' => array_map(
                fn (BookingStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                ManageBooking::MANUAL_STATUSES,
            ),
        ]);
    }

    public function updateStatus(Request $request, Booking $booking, ManageBooking $manage): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['bail', 'required', 'string', Rule::enum(BookingStatus::class)],
        ]);

        $manage->changeStatus($booking->id, BookingStatus::from($data['status']));

        return back();
    }

    public function recordSettlement(Request $request, Booking $booking, ManageBooking $manage): RedirectResponse
    {
        $manage->recordSettlement($booking->id, $request->user()->id);

        return back();
    }

    /** @return array<string, mixed> */
    private function present(Booking $booking): array
    {
        $payments = $booking->relationLoaded('payments') ? $booking->payments : $booking->payments()->get();

        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'court' => $booking->court->name,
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
            'customer' => [
                'id' => $booking->customer->id,
                'name' => $booking->customer->name,
                'phone' => $booking->customer->phone,
                'email' => $booking->customer->email,
            ],
            'dp_status' => $payments->firstWhere('type', 'dp')?->status,
            'settled' => $payments->contains(fn (Payment $payment): bool => $payment->type === 'settlement' && $payment->status === 'verified'),
        ];
    }
}
