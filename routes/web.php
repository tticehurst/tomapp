<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/setup', [SetupController::class, 'index'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
Route::post('/setup/test-ldap', [SetupController::class, 'testLdap'])->name('setup.test-ldap');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    // Route::get('/register', [RegisterController::class, 'index'])->name('register');
    // Route::post('/register', [RegisterController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'access:admin'])->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');
    Route::get('/admin/logs', function () {
        return view('admin.logs.logs');
    })->name('logs');

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'update', 'destroy'])
        ->names('admin.user');
});

Route::middleware(['auth', 'access:inventory'])->group(function () {
    Route::get('/inventory', function () {
        return view('inventory.inventory');
    })->name('inventory');
});

Route::middleware(['auth', 'access:tickets'])->group(function () {
    Route::get('/tickets', function () {
        return view('tickets.tickets');
    })->name('tickets');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileUserController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileUserController::class, 'update'])->name('profile.update');
});

if (! app()->isProduction()) {
    Route::get('/debug/db', function () {
        return [
            'db_database' => config('database.connections.sqlite.database'),
            'env_db' => env('DB_DATABASE'),
            'session_driver' => config('session.driver'),
            'can_write' => is_writable(dirname(config('database.connections.sqlite.database'))),
        ];
    });

    Route::get('/debug/opcache', function () {
        return [
            'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status()['opcache_enabled'],
            'opcache_cache_full' => function_exists('opcache_get_status') && opcache_get_status()['cache_full'],
        ];
    });
}
