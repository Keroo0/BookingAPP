<?php

namespace App\Http\Controllers;

use App\Domain\Payment\SubmitPaymentProof;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentProofController extends Controller
{
    public function store(Request $request, Booking $booking, SubmitPaymentProof $submit): RedirectResponse
    {
        abort_unless($request->user()->id === $booking->customer_id, 403);

        $request->validate([
            'proof' => ['bail', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'proof.required' => 'Pilih berkas bukti transfer terlebih dahulu.',
            'proof.file' => 'Berkas bukti transfer tidak valid.',
            'proof.mimes' => 'Format bukti harus PDF, JPG, JPEG, atau PNG.',
            'proof.max' => 'Ukuran berkas maksimal 2 MB.',
            'proof.uploaded' => 'Berkas gagal diunggah. Pastikan ukuran tidak lebih dari 2 MB lalu coba lagi.',
        ]);

        // shortcut: single proof per booking until verification flow (IF-19) handles review states.
        $submit->handle($booking->id, $request->user()->id, $request->file('proof'));

        return to_route('bookings.show', $booking);
    }
}
