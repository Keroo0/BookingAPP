<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingAvailabilityController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'court_id' => ['bail', 'required', 'integer', 'min:1'],
            'date' => ['bail', 'required', 'date_format:Y-m-d'],
        ]);

        $court = Court::active()->findOrFail($data['court_id']);
        $bookings = Booking::query()
            ->where('court_id', $court->id)
            ->where('date', $data['date'])
            ->holding()
            ->get(['start_time', 'end_time']);

        $hours = DB::table('court_blocks')->where('court_id', $court->id)->where('date', $data['date'])->pluck('start_time')->map(fn (string $time) => substr($time, 0, 5))->all();
        foreach ($bookings as $booking) {
            $start = (int) substr($booking->start_time, 0, 2);
            $end = (int) substr($booking->end_time, 0, 2);
            for ($hour = $start; $hour < $end; $hour++) {
                $hours[] = sprintf('%02d:00', $hour);
            }
        }

        $hours = array_values(array_unique($hours));
        sort($hours);

        return response()->json(['booked' => $hours]);
    }
}
