<?php

namespace App\Http\Controllers;

use App\Domain\Payment\VerifyPayment;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $today = now('Asia/Jakarta');
        $dates = $request->validate(['from' => 'required_with:to|date_format:Y-m-d', 'to' => 'required_with:from|date_format:Y-m-d|after_or_equal:from']);
        $from = $dates['from'] ?? $today->copy()->startOfMonth()->toDateString();
        $to = $dates['to'] ?? $today->copy()->endOfMonth()->toDateString();
        $rows = Booking::whereBetween('date', [$from, $to])
            ->with(['customer:id,name', 'court:id,name', 'payments:id,booking_id,status,type,amount'])
            ->orderByDesc('date')->orderByDesc('start_time')->orderByDesc('id')->get()
            ->map(function (Booking $booking): array {
                $verified = $booking->payments->where('status', VerifyPayment::VERIFIED);
                $dp = $verified->where('type', 'dp')->sum('amount');
                $settlement = $verified->where('type', 'settlement')->sum('amount');
                $status = $booking->status;
                if ($status === BookingStatus::PendingPayment && ! $booking->expires_at?->isFuture()) {
                    $status = BookingStatus::Expired;
                }
                $due = in_array($status, [BookingStatus::Cancelled, BookingStatus::NoShow, BookingStatus::Expired], true) ? 0 : max(0, $booking->total_amount - $dp - $settlement);

                return [
                    'id' => $booking->id, 'code' => $booking->booking_code, 'customer' => $booking->customer->name, 'court' => $booking->court->name,
                    'date' => $booking->date, 'duration' => $booking->duration, 'total' => $booking->total_amount, 'status' => $status->value,
                    'dp' => $dp, 'settlement' => $settlement, 'due' => $due,
                    'payment' => match (true) {
                        $dp + $settlement >= $booking->total_amount => 'Lunas',
                        $dp > 0 => 'DP terverifikasi',
                        $booking->payments->contains('status', 'pending_verification') => 'Menunggu verifikasi',
                        $booking->payments->contains('status', 'rejected') => 'DP ditolak',
                        default => 'Belum dibayar',
                    },
                ];
            });
        $dp = $rows->sum('dp');
        $settlement = $rows->sum('settlement');

        return Inertia::render('Reports', [
            'from' => $from, 'to' => $to, 'rows' => $rows,
            'summary' => ['dp' => $dp, 'settlement' => $settlement, 'due' => $rows->sum('due'), 'revenue' => $dp + $settlement],
        ]);
    }
}
