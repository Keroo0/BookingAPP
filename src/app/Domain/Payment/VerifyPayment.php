<?php

namespace App\Domain\Payment;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class VerifyPayment
{
    public const VERIFIED = 'verified';

    public const REJECTED = 'rejected';

    public const PENDING = 'pending_verification';

    public function approve(int $paymentId, int $adminId): Payment
    {
        return $this->decide($paymentId, $adminId, true);
    }

    public function reject(int $paymentId, int $adminId): Payment
    {
        return $this->decide($paymentId, $adminId, false);
    }

    private function decide(int $paymentId, int $adminId, bool $approve): Payment
    {
        return DB::transaction(function () use ($paymentId, $adminId, $approve): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);
            $booking = Booking::query()->lockForUpdate()->findOrFail($payment->booking_id);

            // Repeated decisions, or a payment whose booking already moved on, keep the first outcome.
            if ($payment->status !== self::PENDING || $booking->status !== BookingStatus::PendingVerification) {
                return $payment;
            }

            if ($approve) {
                $payment->update(['status' => self::VERIFIED]);
                $booking->update(['status' => BookingStatus::Confirmed]);
                $note = 'DP diverifikasi dan diterima admin.';
            } else {
                $payment->update(['status' => self::REJECTED]);
                $booking->update(['status' => BookingStatus::Cancelled]);
                $note = 'Bukti transfer DP ditolak admin. Booking dibatalkan dan slot dilepas.';
            }

            $payment->histories()->create([
                'admin_id' => $adminId,
                'status' => $payment->status,
                'note' => $note,
            ]);

            return $payment;
        });
    }
}
