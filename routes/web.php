<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth middleware

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'access:admin'])->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'update', 'destroy'])
        ->names('admin.user');
});

// Route::middleware(['auth', 'access:inventory'])->group(function () {
//     Route::get('/inventory', function () {
//         return view('inventory.inventory');
//     })->name('inventory');
// });

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileUserController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileUserController::class, 'update'])->name('profile.update');
});

// Route::get('/profile', function () {
//     return view('profile.profile');
// })->name('profile');
