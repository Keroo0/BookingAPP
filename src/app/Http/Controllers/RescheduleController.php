<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RescheduleController extends Controller
{
    public function preview(Request $request, Booking $booking): JsonResponse
    {
        return response()->json($this->propose($request, $booking, false));
    }

    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $this->propose($request, $booking, true);

        return back();
    }

    private function propose(Request $request, Booking $booking, bool $submit): array
    {
        abort_unless($booking->customer_id === $request->user()->id, 403);
        $data = $request->validate(['date' => 'required|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i|regex:/^\d{2}:00$/', 'rate' => 'sometimes|integer']);

        return DB::transaction(function () use ($booking, $data, $submit) {
            $court = Court::active()->lockForUpdate()->findOrFail($booking->court_id);
            $current = Booking::lockForUpdate()->findOrFail($booking->id);
            if ($current->status !== BookingStatus::Confirmed || $current->reschedule || $current->payments()->where('type', 'settlement')->exists() || CarbonImmutable::parse($current->date.' '.$current->start_time, 'Asia/Jakarta')->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages(['schedule' => 'Perubahan hanya sekali untuk booking terkonfirmasi sebelum bermain dan sebelum pelunasan.']);
            }
            $slot = $this->available($current, $court, $data['date'], $data['start_time']);
            $rate = $slot->isWeekend() ? $court->weekend_rate : $court->weekday_rate;
            if (isset($data['rate']) && $rate !== (int) $data['rate']) {
                throw ValidationException::withMessages(['schedule' => 'Tarif berubah. Periksa ulang biaya.']);
            }
            $proposal = ['date' => $data['date'], 'start_time' => $data['start_time'], 'rate' => $rate, 'difference' => $rate * $current->duration - $current->total_amount, 'decision' => 'pending'];
            if ($submit) {
                $current->update(['status' => BookingStatus::RescheduleRequested, 'reschedule' => $proposal]);
            }

            return $proposal;
        });
    }

    private function available(Booking $booking, Court $court, string $date, string $time): CarbonImmutable
    {
        $start = CarbonImmutable::parse("$date $time", 'Asia/Jakarta');
        $end = $start->addHours($booking->duration);
        $from = $start->format('H:i:s');
        $until = $end->format('H:i:s');
        if ($start->lessThanOrEqualTo(now()) || $from < $court->opens_at || ! $end->isSameDay($start) || $until > $court->closes_at
        || ($date === $booking->date && $from === $booking->start_time)
        || DB::table('court_blocks')->where('court_id', $court->id)->where('date', $date)->where('start_time', '>=', $from)->where('start_time', '<', $until)->exists()
        || Booking::holding()->whereKeyNot($booking->id)->where('court_id', $court->id)->where('date', $date)->where('start_time', '<', $until)->where('end_time', '>', $from)->exists()) {
            throw ValidationException::withMessages(['schedule' => 'Jadwal tidak tersedia. Pilih tanggal atau jam lain.']);
        }

        return $start;
    }
}
