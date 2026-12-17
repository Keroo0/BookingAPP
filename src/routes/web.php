<?php

use App\Http\Controllers\CourtController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home', [
    'role' => auth()->user()?->role ?? 'guest',
]))->name('home');

Route::get('/courts', CourtController::class)->name('courts.index');

Route::middleware('guest')->group(function (): void {
    Route::inertia('/register', 'Register')->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->name('register.store');
    Route::inertia('/login', 'Login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', fn () => Inertia::render('Dashboard', [
        'role' => auth()->user()->role,
    ]))->name('dashboard');
});

if (app()->environment('local', 'testing')) {
    Route::inertia('/preview/components', 'Components');
    Route::inertia('/preview/layout', 'LayoutPreview');
}
