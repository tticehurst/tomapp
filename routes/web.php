<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth middleware

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class,    'showForm'])->name('login');
    Route::post('/login', [LoginController::class,    'login']);
    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'access:1'])->group(function () {
    Route::get('/admin', function () {
        return view('admin.admin');
    })->name('admin');
});

Route::middleware(['auth', 'access:7'])->group(function () {
    Route::get('/profile', function () {
        return view('profile.profile');
    })->name('profile');
});
