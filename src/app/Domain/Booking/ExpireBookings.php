<?php

namespace App\Domain\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ExpireBookings
{
    public function sweep(): int
    {
        return DB::transaction(function (): int {
            $ids = Booking::query()
                ->where('status', BookingStatus::PendingPayment)
                ->where('expires_at', '<=', CarbonImmutable::now('UTC'))
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');

            return $this->expire($ids->all());
        });
    }

    public function releaseOverlapping(int $courtId, string $startDb, string $endDb): int
    {
        $ids = Booking::query()
            ->where('court_id', $courtId)
            ->where('status', BookingStatus::PendingPayment)
            ->where('expires_at', '<=', CarbonImmutable::now('UTC'))
            ->whereRaw("period && tsrange(?, ?, '[)')", [$startDb, $endDb])
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        return $this->expire($ids->all());
    }

    /** @param list<int> $ids */
    private function expire(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return Booking::query()
            ->whereKey($ids)
            ->where('status', BookingStatus::PendingPayment)
            ->update(['status' => BookingStatus::Expired]);
    }
}
