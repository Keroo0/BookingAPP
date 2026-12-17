<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingQuoteController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'court_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i', 'ends_with::00'],
            'duration' => ['required', 'integer', 'between:1,24'],
        ]);

        $court = Court::active()->findOrFail($data['court_id']);
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['start_time'], 'Asia/Jakarta');
        $duration = (int) $data['duration'];
        $end = $start->addHours($duration);

        if ($start->isPast() || $start < $start->setTimeFromTimeString($court->opens_at)
            || $end > $start->setTimeFromTimeString($court->closes_at)) {
            throw ValidationException::withMessages(['start_time' => 'Pilih jam yang masih tersedia dalam jam operasional.']);
        }

        $rate = $start->isWeekend() ? $court->weekend_rate : $court->weekday_rate;
        $total = $rate * $duration;
        $deposit = intdiv($total * 3 + 5, 10);

        return response()->json([
            'hourly_rate' => $rate,
            'end_time' => $end->format('H:i'),
            'total' => $total,
            'deposit' => $deposit,
            'balance' => $total - $deposit,
        ])->header('Cache-Control', 'no-store');
    }
}
