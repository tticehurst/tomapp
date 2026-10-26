<?php

use App\Http\Controllers\Admin\AdminLogController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Profile\ProfileUserController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SetupController;
use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'))->name('welcome')->middleware('auth');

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

Route::middleware(['auth', 'role_or_permission:admin|access admin'])->group(function () {
    Route::get('/admin', [AdminUserController::class, 'index'])->name('admin');
    Route::get('/admin/logs', [AdminLogController::class, 'index'])->name('logs');
    Route::patch('admin/settings', [AdminSettingController::class, 'update'])
        ->name('admin.settings.update');

    Route::resource('admin/user', AdminUserController::class)
        ->only(['edit', 'destroy'])
        ->names('admin.user');

    Route::patch('admin/user/{user}/roles', [AdminUserController::class, 'updateRoles'])
        ->name('admin.user.roles');

    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

Route::middleware(['auth', 'ldap', 'role_or_permission:admin|access admin'])->group(function () {
    Route::patch('admin/user/{user}/rooms', [AdminUserController::class, 'updateRooms'])
        ->name('admin.user.rooms');
});

Route::middleware(['auth', 'permission:access inventory'])->group(function () {
    Route::get('/inventory', fn () => view('inventory.inventory'))->name('inventory');
});

Route::middleware(['auth', 'permission:access reports'])->group(function () {
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::post('/reports/{report}', [ReportsController::class, 'generate'])->name('reports.generate');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileUserController::class, 'show'])->name('profile');
    Route::patch('/profile/{user}', [ProfileUserController::class, 'update'])->name('profile.update');
});

if (! app()->isProduction()) {
    Route::get('/debug/db', fn () => [
        'db_database' => config('database.connections.sqlite.database'),
        'session_driver' => config('session.driver'),
        'can_write' => is_writable(dirname(config('database.connections.sqlite.database'))),
    ]);

    Route::get('/debug/opcache', fn () => [
        'opcache_enabled' => function_exists('opcache_get_status') && opcache_get_status()['opcache_enabled'],
        'opcache_cache_full' => function_exists('opcache_get_status') && opcache_get_status()['cache_full'],
    ]);

    Route::get('/debug/logs', fn () => Log::all());

    Route::get('/debug/ldap/users', fn () => LdapUser::all()->map(fn ($user) => [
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
    ]));

    Route::get('/debug/ldap/rooms', fn () => DomainController::first()->getRooms());

    Route::get('/debug/ldap', fn () => json_decode(
        json_encode(DomainController::first()->query()->get(), JSON_INVALID_UTF8_SUBSTITUTE),
        true
    ));
}
