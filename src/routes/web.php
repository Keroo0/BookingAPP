<?php

use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::inertia('/register', 'Register')->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->name('register.store');
});

if (app()->environment('local', 'testing')) {
    Route::inertia('/preview/components', 'Components');
    Route::inertia('/preview/layout', 'LayoutPreview');
}
