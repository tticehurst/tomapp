<?php

use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\RoomsController;
use App\Http\Controllers\SetupController;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Log;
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
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

Route::middleware(['auth', 'access:admin'])->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');
    Route::get('/admin/logs', [AdminLogController::class, 'index'])->name('logs');
    Route::patch('admin/settings', [AdminSettingController::class, 'update'])
        ->name('admin.settings.update');

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'destroy'])
        ->names('admin.user');

    Route::patch('admin/user/{user}/permissions', [AdminUserController::class, 'updatePermissions'])
        ->name('admin.user.permissions');
    Route::patch('admin/user/{user}/rooms', [AdminUserController::class, 'updateRooms'])
        ->name('admin.user.rooms');

    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::middleware(['auth', 'ldap'])->group(function () {
    Route::get('/rooms', [RoomsController::class, 'index'])->name('rooms');
    Route::resource('/rooms/room', RoomsController::class)->only(['edit', 'update'])->names('rooms.room');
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
    Route::patch('/profile/{user}', [ProfileUserController::class, 'update'])->name('profile.update');
});

if (! app()->isProduction()) {
    Route::get('/debug/db', function () {
        return [
            'db_database' => config('database.connections.sqlite.database'),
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
    Route::get('/debug/logs', function () {
        return Log::all();
    });
    Route::get('/debug/ldap/users', function () {
        $users = LdapUser::all();

        return $users->map(fn ($user) => [
            'name' => $user->getName(),
            'mail' => $user->getFirstAttribute('mail'),
            'department' => $user->getFirstAttribute('department'),
            'title' => $user->getFirstAttribute('title'),
            'names' => [
                'cn' => $user->getFirstAttribute('cn'),
                'uid' => $user->getFirstAttribute('uid'),
                'samaccountname' => $user->getFirstAttribute('samaccountname'),
                'name' => $user->getFirstAttribute('name'),
            ],
        ]);
    });
    Route::get('/debug/ldap/rooms', function () {
        $controller = DomainController::first();

        return $controller->getRooms();
    });

    Route::get('/debug/ldap', function () {
        $controller = DomainController::first();
        $results = $controller->query()->get();

        return json_decode(
            json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE),
            true
        );
    });
}
