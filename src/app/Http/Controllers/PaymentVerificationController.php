<?php

namespace App\Http\Controllers;

use App\Domain\Payment\VerifyPayment;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentVerificationController extends Controller
{
    public function index(): Response
    {
        $payments = Payment::query()
            ->with(['booking.court:id,name', 'booking.customer:id,name,phone', 'histories'])
            ->where('status', VerifyPayment::PENDING)
            ->whereHas('booking', fn ($query) => $query->where('status', 'pending_verification'))
            ->latest('id')
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'proof_name' => $payment->proof_name,
                'proof_mime' => $payment->proof_mime,
                'proof_size' => $payment->proof_size,
                'proof_url' => route('payments.proof', $payment),
                'uploaded_at' => $payment->created_at?->toIso8601String(),
                'histories' => $payment->histories->sortBy('id')->map(fn ($history): array => [
                    'status' => $history->status,
                    'note' => $history->note,
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->values(),
                'booking' => [
                    'id' => $payment->booking->id,
                    'booking_code' => $payment->booking->booking_code,
                    'customer' => $payment->booking->customer->name,
                    'phone' => $payment->booking->customer->phone,
                    'court' => $payment->booking->court->name,
                    'date' => $payment->booking->date,
                    'start_time' => substr($payment->booking->start_time, 0, 5),
                    'end_time' => substr($payment->booking->end_time, 0, 5),
                    'duration' => $payment->booking->duration,
                    'total_amount' => $payment->booking->total_amount,
                    'dp_amount' => $payment->booking->dp_amount,
                    'balance' => $payment->booking->total_amount - $payment->booking->dp_amount,
                    'status' => $payment->booking->status->value,
                    'status_label' => $payment->booking->status->label(),
                ],
            ]);

        return Inertia::render('PaymentVerification', [
            'role' => 'admin',
            'payments' => $payments,
        ]);
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path, $payment->proof_name, [
            'Content-Type' => $payment->proof_mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, Payment $payment, VerifyPayment $verify): RedirectResponse
    {
        $verify->approve($payment->id, $request->user()->id);

        return to_route('payments.verification.index');
    }

    public function reject(Request $request, Payment $payment, VerifyPayment $verify): RedirectResponse
    {
        $verify->reject($payment->id, $request->user()->id);

        return to_route('payments.verification.index');
    }
}
