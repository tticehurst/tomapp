<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Auth middleware

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// Access level 1 (Superadmin)

Route::middleware(['auth', 'access:admin'])->group(function () {
    Route::get('/admin', function () {
        $users = User::all();

        return view('admin.admin', compact('users'));
    })->name('admin');

    Route::get('/admin/user/{user}', function (User $user) {
        return view('admin.user', compact('user'));
    })->name('admin.user');
});

Route::middleware(['auth', 'access:inventory'])->group(function () {
    Route::get('/inventory', function () {
        return view('inventory.inventory');
    })->name('inventory');
});

// Access level 7 (Normal users and above)

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', function () {
        return view('profile.profile');
    })->name('profile');
});
