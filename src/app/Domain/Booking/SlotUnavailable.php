<?php

namespace App\Domain\Booking;

use RuntimeException;

class SlotUnavailable extends RuntimeException
{
    public const MESSAGE = 'Slot baru saja diambil orang lain. Pilih jam atau tanggal lain.';
}
