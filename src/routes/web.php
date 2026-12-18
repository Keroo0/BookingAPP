<?php

use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\BookingAvailabilityController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingQuoteController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\PaymentVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RescheduleController;
use App\Http\Controllers\ScheduleController;
use App\Models\Court;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home', [
    'rates' => Court::active()->orderBy('id')->first(['weekday_rate', 'weekend_rate']),
    'role' => auth()->user()?->role ?? 'guest',
]))->name('home');

Route::get('/courts', CourtController::class)->name('courts.index');
Route::get('/booking/quote', BookingQuoteController::class)->name('booking.quote');
Route::get('/booking/availability', BookingAvailabilityController::class)->name('booking.availability');

Route::get('/booking', function (Request $request) {
    $court = Court::active()->find($request->integer('court'));
    abort_if(! $court, 404);

    return Inertia::render('Booking', [
        'role' => auth()->user()?->role ?? 'guest',
        'court' => $court->only(['id', 'name', 'opens_at', 'closes_at', 'weekday_rate', 'weekend_rate']),
        'customers' => auth()->user()?->role === 'admin'
            ? User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'phone'])
            : [],
    ]);
})->name('booking');

Route::middleware('guest')->group(function (): void {
    Route::inertia('/register', 'Register')->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->name('register.store');
    Route::inertia('/login', 'Login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/bookings/{booking}/payment-proof', [PaymentProofController::class, 'store'])->name('bookings.proof.store');
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/admin/reports', ReportController::class);
    Route::post('/admin/bookings/{booking}/reschedule', [RescheduleController::class, 'decide']);
    Route::get('/admin/customers', [AdminBookingController::class, 'customers']);
    Route::put('/admin/rates', [ScheduleController::class, 'rates']);
    Route::get('/admin/schedule', [ScheduleController::class, 'index']);
    Route::put('/admin/schedule/{court}', [ScheduleController::class, 'update'])->whereNumber('court');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/payments/verification', [PaymentVerificationController::class, 'index'])->name('payments.verification.index');
    Route::get('/payments/{payment}/proof', [PaymentVerificationController::class, 'proof'])->name('payments.proof');
    Route::post('/payments/{payment}/approve', [PaymentVerificationController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [PaymentVerificationController::class, 'reject'])->name('payments.reject');
    Route::get('/admin/bookings', [AdminBookingController::class, 'index'])->name('admin.bookings.index');
    Route::get('/admin/bookings/{booking}', [AdminBookingController::class, 'show'])->name('admin.bookings.show');
    Route::patch('/admin/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('admin.bookings.status');
    Route::post('/admin/bookings/{booking}/settlement', [AdminBookingController::class, 'recordSettlement'])->name('admin.bookings.settlement');
});

Route::middleware(['auth', 'role:customer'])->group(function (): void {
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel']);
    Route::get('/bookings/{booking}/reschedule', [RescheduleController::class, 'preview']);
    Route::post('/bookings/{booking}/reschedule', [RescheduleController::class, 'store']);
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

if (app()->environment('local', 'testing')) {
    Route::inertia('/preview/components', 'Components');
    Route::inertia('/preview/layout', 'LayoutPreview');
}
