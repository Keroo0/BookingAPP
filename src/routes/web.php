<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

if (app()->environment('local', 'testing')) {
    Route::inertia('/preview/components', 'Components');
    Route::inertia('/preview/layout', 'LayoutPreview');
}
