<?php

namespace App\Console\Commands;

use App\Domain\Booking\ExpireBookings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:sweep-expired')]
#[Description('Lepaskan slot booking pending_payment yang melewati batas pembayaran.')]
class SweepExpiredBookings extends Command
{
    public function handle(ExpireBookings $expire): int
    {
        $count = $expire->sweep();
        $this->info("{$count} booking kedaluwarsa dilepas.");

        return self::SUCCESS;
    }
}
