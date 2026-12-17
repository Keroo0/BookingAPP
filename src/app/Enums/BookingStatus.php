<?php

namespace App\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingVerification = 'pending_verification';
    case Confirmed = 'confirmed';
    case RescheduleRequested = 'reschedule_requested';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu bayar',
            self::PendingVerification => 'Menunggu verifikasi',
            self::Confirmed => 'Terkonfirmasi',
            self::RescheduleRequested => 'Reschedule diproses',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
            self::NoShow => 'Tidak hadir',
        };
    }

    /** @return list<string> */
    public static function holding(): array
    {
        return [
            self::PendingPayment->value,
            self::PendingVerification->value,
            self::Confirmed->value,
            self::RescheduleRequested->value,
        ];
    }
}
