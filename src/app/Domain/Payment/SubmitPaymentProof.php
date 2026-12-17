<?php

namespace App\Domain\Payment;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SubmitPaymentProof
{
    public const INVALID_PROOF = 'Bukti transfer tidak dapat diterima untuk booking ini.';

    public function handle(int $bookingId, int $customerId, UploadedFile $file): Payment
    {
        $stored = null;

        try {
            [$booking, $payment] = DB::transaction(function () use ($bookingId, $customerId, $file, &$stored): array {
                $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);
                abort_unless($booking->customer_id === $customerId, 403);

                if ($booking->status !== BookingStatus::PendingPayment) {
                    throw ValidationException::withMessages(['proof' => self::INVALID_PROOF]);
                }

                if ($booking->expires_at === null || ! $booking->expires_at->isAfter(CarbonImmutable::now('UTC'))) {
                    $booking->update(['status' => BookingStatus::Expired]);

                    return [$booking, null];
                }

                $stored = $file->store('payment-proofs/'.$booking->id, 'local');

                $payment = Payment::create([
                    'booking_id' => $booking->id,
                    'type' => 'dp',
                    'amount' => $booking->dp_amount,
                    'status' => BookingStatus::PendingVerification->value,
                    'proof_path' => $stored,
                    'proof_name' => $file->getClientOriginalName(),
                    'proof_mime' => $file->getMimeType(),
                    'proof_size' => $file->getSize(),
                ]);

                $payment->histories()->create([
                    'status' => BookingStatus::PendingVerification->value,
                    'note' => 'Bukti transfer DP diunggah pelanggan.',
                ]);

                $booking->update(['status' => BookingStatus::PendingVerification]);

                return [$booking, $payment];
            });
        } catch (\Throwable $exception) {
            if ($stored !== null) {
                Storage::disk('local')->delete($stored);
            }
            throw $exception;
        }

        if ($payment === null) {
            throw ValidationException::withMessages(['proof' => 'Waktu pembayaran habis. Booking sudah kedaluwarsa.']);
        }

        return $payment;
    }
}
