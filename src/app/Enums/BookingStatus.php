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
