<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    public function rates(Request $request): RedirectResponse
    {
        $rule = 'required|integer|min:1000|max:89000000|multiple_of:1000';
        $rates = $request->validate(['weekday_rate' => $rule, 'weekend_rate' => $rule]);
        Court::active()->update($rates);

        return back();
    }

    public function index(Request $request): Response
    {
        $date = $request->validate(['date' => 'sometimes|date_format:Y-m-d'])['date'] ?? now('Asia/Jakarta')->toDateString();

        return Inertia::render('Schedule', [
            'date' => $date,
            'courts' => Court::active()->orderBy('id')->get(['id', 'name', 'opens_at', 'closes_at', 'weekday_rate', 'weekend_rate']),
            'blocks' => DB::table('court_blocks')->where('date', $date)->get(['court_id', 'start_time']),
            'bookings' => Booking::holding()->where('date', $date)->get(['court_id', 'start_time', 'end_time']),
        ]);
    }

    public function update(Request $request, int $court): RedirectResponse
    {
        $data = $request->validate(['date' => 'required|date_format:Y-m-d', 'start_time' => 'required|date_format:H:i|regex:/^\d{2}:00$/', 'blocked' => 'required|boolean']);
        DB::transaction(function () use ($court, $data) {
            $field = Court::active()->lockForUpdate()->findOrFail($court);
            $time = $data['start_time'].':00';
            $key = ['court_id' => $court, 'date' => $data['date'], 'start_time' => $time];
            $blocks = DB::table('court_blocks');
            if (! $data['blocked']) {
                $blocks->where($key)->delete();

                return;
            }
            if ($time < $field->opens_at || $time >= $field->closes_at || Booking::holding()->where('court_id', $court)->where('date', $data['date'])->where('start_time', '<=', $time)->where('end_time', '>', $time)->exists()) {
                throw ValidationException::withMessages(['start_time' => 'Jam ini sudah dipesan atau di luar jam operasional.']);
            }
            $blocks->insertOrIgnore($key);
        });

        return back();
    }
}
