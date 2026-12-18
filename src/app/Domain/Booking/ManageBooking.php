<?php

namespace App\Domain\Booking;

use App\Domain\Payment\VerifyPayment;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageBooking
{
    /** @var list<BookingStatus> */
    public const MANUAL_STATUSES = [
        BookingStatus::Cancelled,
        BookingStatus::NoShow,
        BookingStatus::Completed,
    ];

    public function changeStatus(int $bookingId, BookingStatus $target, bool $byCustomer = false): Booking
    {
        return DB::transaction(function () use ($bookingId, $target, $byCustomer): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if ($booking->status === $target) {
                return $booking;
            }

            $start = CarbonImmutable::parse($booking->date.' '.$booking->start_time, 'Asia/Jakarta');
            if ($byCustomer && ($target !== BookingStatus::Cancelled || ! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::RescheduleRequested], true) || $start->lessThanOrEqualTo(now()))) {
                throw ValidationException::withMessages(['status' => 'Pembatalan hanya sebelum jadwal bermain untuk booking terkonfirmasi.']);
            }
            if ($target === BookingStatus::NoShow && now()->lessThanOrEqualTo($start->addMinutes(30))) {
                throw ValidationException::withMessages(['status' => 'Tidak hadir hanya setelah lewat 30 menit dari jam mulai.']);
            }
            if ($target === BookingStatus::Confirmed) {
                throw ValidationException::withMessages(['status' => 'Konfirmasi booking hanya melalui verifikasi DP.']);
            }

            if (! in_array($target, self::MANUAL_STATUSES, true)) {
                throw ValidationException::withMessages(['status' => 'Status '.$target->label().' tidak dapat diubah manual.']);
            }

            if ($target === BookingStatus::Cancelled
                && ! in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::PendingVerification, BookingStatus::Confirmed, BookingStatus::RescheduleRequested], true)) {
                throw ValidationException::withMessages(['status' => 'Booking dengan status ini tidak dapat dibatalkan.']);
            }

            if ($target === BookingStatus::NoShow && $booking->status !== BookingStatus::Confirmed) {
                throw ValidationException::withMessages(['status' => 'Hanya booking terkonfirmasi yang dapat ditandai tidak hadir.']);
            }

            if ($target === BookingStatus::Completed) {
                if ($booking->status !== BookingStatus::Confirmed || ! $this->hasVerifiedPayment($booking, 'dp')) {
                    throw ValidationException::withMessages(['status' => 'Booking dapat diselesaikan setelah DP terverifikasi.']);
                }
                if (! $this->hasVerifiedPayment($booking, 'settlement')) {
                    throw ValidationException::withMessages(['status' => 'Booking dapat diselesaikan setelah pelunasan tercatat.']);
                }
            }

            if ($target === BookingStatus::Cancelled && $booking->status === BookingStatus::RescheduleRequested) {
                $booking->reschedule = array_merge($booking->reschedule ?? [], ['decision' => 'cancelled']);
            }
            $booking->update(['status' => $target]);

            return $booking;
        });
    }

    public function recordSettlement(int $bookingId, int $adminId): Payment
    {
        try {
            return DB::transaction(function () use ($bookingId, $adminId): Payment {
                $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
                $existing = Payment::query()
                    ->where('booking_id', $booking->id)
                    ->where('type', 'settlement')
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return $existing;
                }

                if ($booking->status !== BookingStatus::Confirmed || ! $this->hasVerifiedPayment($booking, 'dp')) {
                    throw ValidationException::withMessages(['settlement' => 'Pelunasan hanya dapat dicatat untuk booking yang DP-nya sudah terverifikasi.']);
                }

                $amount = $booking->total_amount - $booking->dp_amount;

                if ($amount <= 0) {
                    throw ValidationException::withMessages(['settlement' => 'Booking ini tidak memiliki sisa pembayaran.']);
                }

                $payment = Payment::create([
                    'booking_id' => $booking->id,
                    'type' => 'settlement',
                    'amount' => $amount,
                    'status' => VerifyPayment::VERIFIED,
                ]);

                $payment->histories()->create([
                    'admin_id' => $adminId,
                    'status' => VerifyPayment::VERIFIED,
                    'note' => 'Pelunasan dicatat admin.',
                ]);

                return $payment;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23505' || ! str_contains($exception->getMessage(), 'payments_one_settlement_per_booking')) {
                throw $exception;
            }

            return Payment::query()->where('booking_id', $bookingId)->where('type', 'settlement')->sole();
        }
    }

    private function hasVerifiedPayment(Booking $booking, string $type): bool
    {
        return $booking->payments()
            ->where('type', $type)
            ->where('status', VerifyPayment::VERIFIED)
            ->exists();
    }
}
