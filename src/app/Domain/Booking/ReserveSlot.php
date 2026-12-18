<?php

namespace App\Domain\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReserveSlot
{
    public const INVALID_RANGE = 'Pilih jam yang masih tersedia dalam jam operasional.';

    public function __construct(private readonly ExpireBookings $expired) {}

    public function handle(int $courtId, int $customerId, string $date, string $startTime, int $duration): Booking
    {
        $start = $this->startAt($date, $startTime, $duration);

        return DB::transaction(function () use ($courtId, $customerId, $date, $start, $duration): Booking {
            $court = Court::active()->lockForUpdate()->findOrFail($courtId);
            $end = $start->addHours($duration);
            $opens = $start->setTimeFromTimeString($court->opens_at);
            $closes = $start->setTimeFromTimeString($court->closes_at);

            if ($start->isPast() || $start < $opens || $end > $closes) {
                throw ValidationException::withMessages(['start_time' => self::INVALID_RANGE]);
            }

            if (DB::table('court_blocks')->where('court_id', $courtId)->where('date', $date)->where('start_time', '>=', $start->format('H:i:s'))->where('start_time', '<', $end->format('H:i:s'))->exists()) {
                throw new SlotUnavailable(SlotUnavailable::MESSAGE);
            }
            $startDb = $start->format('Y-m-d H:i:s');
            $endDb = $end->format('Y-m-d H:i:s');
            $now = CarbonImmutable::now('UTC');
            $this->expired->releaseOverlapping($court->id, $startDb, $endDb);

            $rate = $start->isWeekend() ? $court->weekend_rate : $court->weekday_rate;
            $total = $rate * $duration;
            $deposit = intdiv($total * 3 + 5, 10);

            try {
                $booking = Booking::create([
                    'court_id' => $court->id,
                    'customer_id' => $customerId,
                    'date' => $date,
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $end->format('H:i:s'),
                    'duration' => $duration,
                    'hourly_rate' => $rate,
                    'total_amount' => $total,
                    'dp_amount' => $deposit,
                    'status' => BookingStatus::PendingPayment,
                    'expires_at' => $now->addMinutes(10),
                    'period' => "[$startDb,$endDb)",
                ]);
            } catch (QueryException $exception) {
                if ($exception->getCode() !== '23P01' || ! str_contains($exception->getMessage(), 'bookings_no_active_overlap')) {
                    throw $exception;
                }

                throw new SlotUnavailable(SlotUnavailable::MESSAGE, previous: $exception);
            }

            $booking->update([
                'booking_code' => sprintf('IF-%s-%03d', $start->format('ymd'), $booking->id),
            ]);

            return $booking->refresh();
        });
    }

    private function startAt(string $date, string $startTime, int $duration): CarbonImmutable
    {
        try {
            $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', "$date $startTime", 'Asia/Jakarta');
        } catch (InvalidFormatException) {
            $start = null;
        }

        if (! $start || $start->format('Y-m-d H:i') !== "$date $startTime" || $duration < 1) {
            throw ValidationException::withMessages(['start_time' => self::INVALID_RANGE]);
        }

        return $start;
    }
}
