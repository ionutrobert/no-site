<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'firms')->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('firms', 'firms')
    ->name('firms');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__ . '/auth.php';
